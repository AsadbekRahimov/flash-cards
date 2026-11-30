<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Analytics\Enums\ProductEventName;
use App\Domain\Analytics\Services\ProductEventRecorder;
use App\Domain\Billing\DTO\BillingCatalog;
use App\Domain\Billing\Enums\OfferPlacement;
use App\Domain\Billing\Enums\Plan;
use App\Domain\Billing\Enums\SubscriptionProvider;
use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Billing\Exceptions\CheckoutException;
use App\Domain\Billing\Support\AutoRenewal;
use App\Domain\Billing\Support\BillingPeriods;
use App\Domain\Billing\Support\OrgTiers;
use App\Domain\Billing\Support\PayerSnapshot;
use App\Domain\Billing\Support\ProviderTransactionTimeout;
use App\Domain\Billing\Support\SubscriptionLiveness;
use App\Models\Learner;
use App\Models\Offer;
use App\Models\Organization;
use App\Models\PaymentOrder;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Starts a purchase (docs/13 §2.1, §4.4, §5): validates plan / period / provider / currency
 * against config('billing'), prices the order ON THE SERVER (list price, open offer), writes a
 * pending `payment_orders` row in a short transaction and only then — outside any transaction —
 * asks the provider for the payment link (docs/13 §3 rule 2).
 *
 * Lock order inside `create()` (docs/13 §3): [pending orders holding the offer FOR UPDATE] ->
 * subject row -> (read subscriptions) -> [offers FOR UPDATE] -> INSERT payment_orders. The holder
 * rows are locked BEFORE the subject, in the same direction as PaymentApplier (order -> subject ->
 * ... -> offer), so a webhook holding an order and waiting for the subject cannot form a cycle with
 * a checkout. A holder that appears between the holder lock and the subject lock (a parallel
 * checkout of the same learner) is detected under the subject lock and the attempt is retried.
 *
 * Offer reservation (docs/13 "Реализация 2B.7a"): a discounted checkout cancels the previous
 * pending holder of the offer (`meta.canceled_reason = offer_moved`) — its token dies at every
 * provider pre-check (Stars pre_checkout, Payme CheckPerform/Create, Click Prepare) — unless the
 * provider is mid-payment on it (open transaction), in which case `offer_busy` is thrown.
 */
#[Scoped]
final class CheckoutService
{
    public const VIA_TWA = 'twa';

    public const VIA_BOT = 'bot';

    public const VIA_ORG_PANEL = 'org_panel';

    public const VIA_ADMIN = 'admin';

    /** Attempts of the order transaction when a parallel checkout keeps inserting a new holder of the offer. */
    private const MAX_ATTEMPTS = 3;

    /** A pending Stars order is swept this many days after `expires_at` ("Реализация 2A.8"). */
    public const STARS_SWEEP_GRACE_DAYS = 7;

    public function __construct(
        private readonly BillingProviderRegistry $providers,
        private readonly OfferService $offers,
        private readonly SubscriptionService $subscriptions,
        private readonly ProductEventRecorder $events,
    ) {}

    /**
     * @param  string  $period  `month` | `quarter` | `year` (config('billing.periods')); organizations: `billing.org_periods` only
     * @param  string|null  $tier  organization tariff (required for organizations, ignored for learners)
     * @param  string  $via  `twa` | `bot` | `org_panel` | `admin`
     * @param  Offer|null  $offer  explicit offer; null = the learner's best applicable open offer, if any
     * @param  OfferPlacement|null  $placement  where the TWA's purchase sheet was opened from: a prop of `checkout.started` only (docs/13 §5.1)
     *
     * @throws CheckoutException price_not_configured | provider_disabled | provider_not_supported | checkout_conflict | tier_change_requires_support | too_many_pending | offer_not_applicable | offer_busy | invalid_period | invalid_tier
     */
    public function create(
        Learner|Organization $subscriber,
        Plan $plan,
        string $period,
        SubscriptionProvider $provider,
        ?string $tier,
        string $via,
        ?Offer $offer = null,
        ?CarbonImmutable $now = null,
        ?OfferPlacement $placement = null,
    ): PaymentOrder {
        $now ??= CarbonImmutable::now();
        $subscriberType = SubscriptionService::subscriberType($subscriber);

        if ($plan->rank() <= Plan::Free->rank()) {
            throw CheckoutException::priceNotConfigured("plan {$plan->value}");
        }

        if (! BillingPeriods::exists($period) || ($subscriber instanceof Organization && ! in_array($period, BillingPeriods::forOrganizations(), true))) {
            throw CheckoutException::invalidPeriod($period);
        }

        if (! $this->providers->isEnabled($provider)) {
            throw CheckoutException::providerDisabled($provider->value);
        }

        $currency = $provider->currency();
        if ($currency === null || ! $this->providers->for($provider)->supports($subscriberType, $currency)) {
            throw CheckoutException::providerNotSupported($provider->value, $subscriberType, $currency ?? '-');
        }

        $tier = $subscriber instanceof Organization ? $tier : null;
        $listAmount = $this->listPrice($subscriber, $plan, $tier, $period, $currency);

        if ($provider === SubscriptionProvider::TelegramStars && $period === 'month'
            && $listAmount > (int) config('billing.providers.telegram_stars.max_subscription_price', 10_000)) {
            throw CheckoutException::priceNotConfigured("a Stars subscription above the provider cap ({$listAmount} XTR)");
        }

        if ($offer === null && $subscriber instanceof Learner) {
            $offer = $this->offers->applicableFor($subscriber, $plan, $period, $now);
        }

        if ($offer !== null) {
            if (! ($subscriber instanceof Learner) || $offer->learner_id !== $subscriber->id
                || ! $offer->isOpenAt($now) || ! $offer->covers($plan->value, $period)) {
                throw CheckoutException::offerNotApplicable();
            }
        }

        $amount = $offer === null ? $listAmount : $this->offers->apply($offer, $listAmount, $currency);
        $maxPending = max(1, (int) config('billing.checkout.max_pending_per_subscriber', 3));
        $ttl = max(1, (int) config('billing.checkout.order_ttl_minutes', 1440));

        $order = null;
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS && $order === null; $attempt++) {
            $order = DB::transaction(function () use ($subscriber, $subscriberType, $plan, $tier, $period, $provider, $currency, $amount, $listAmount, $offer, $via, $now, $maxPending, $ttl, $placement): ?PaymentOrder {
                return $this->insertOrder($subscriber, $subscriberType, $plan, $tier, $period, $provider, $currency, $amount, $listAmount, $offer, $via, $now, $maxPending, $ttl, $placement);
            });
        }

        if ($order === null) {
            // A parallel checkout of this learner kept moving the offer under us: give up, the client retries.
            throw CheckoutException::offerBusy();
        }

        try {
            $link = $this->providers->for($provider)->createCheckout($order);
        } catch (Throwable $e) {
            // The provider call is outside the transaction: a failure must not leave a payable order behind.
            $order->refresh()->fill(['status' => PaymentOrder::STATUS_FAILED, 'meta' => [...$order->meta, 'checkout_error' => $e::class]])->save();
            Log::error('billing.checkout_failed', ['payment_order_id' => $order->id, 'provider' => $provider->value, 'exception' => $e::class, 'error' => Str::limit($e->getMessage(), 200)]);

            throw $e;
        }

        // Between the commit and here the order may have been released by a payment on the previous holder
        // (OfferService::releaseHolders) or closed by a competing payment — its reason must survive: re-read
        // under the row lock (a short transaction on `payment_orders` only, docs/13 §3 rule 1) and merge.
        DB::transaction(function () use ($order, $link): void {
            /** @var PaymentOrder $locked */
            $locked = PaymentOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $locked->fill([
                'provider_ref' => $link->url,
                'meta' => [...$locked->meta, 'checkout' => ['kind' => $link->kind, 'expires_at' => $link->expiresAt->toIso8601String()]],
            ])->save();
            $order->setRawAttributes($locked->getAttributes(), true);
        });

        return $order;
    }

    /**
     * One attempt of the order transaction (see the class docblock for the lock order). Returns
     * null when a holder of the offer appeared between the holder lock and the subject lock —
     * the caller retries and locks it too.
     *
     * @throws CheckoutException checkout_conflict | tier_change_requires_support | too_many_pending | offer_not_applicable | offer_busy
     */
    private function insertOrder(
        Learner|Organization $subscriber,
        string $subscriberType,
        Plan $plan,
        ?string $tier,
        string $period,
        SubscriptionProvider $provider,
        string $currency,
        int $amount,
        int $listAmount,
        ?Offer $offer,
        string $via,
        CarbonImmutable $now,
        int $maxPending,
        int $ttl,
        ?OfferPlacement $placement,
    ): ?PaymentOrder {
        // 1. The pending orders that hold this offer — before the subject (docs/13 §3).
        $holders = $offer === null ? (new PaymentOrder)->newCollection() : $this->offers->lockHolders($offer);
        $holderIds = array_values(array_map(static fn (PaymentOrder $holder): int => $holder->id, $holders->all()));

        // 2. The subject.
        $this->lockSubject($subscriber);

        if ($offer !== null && $this->offers->holderIds($offer) !== $holderIds) {
            // A checkout that committed while we waited for the subject inserted a holder we did not lock.
            return null;
        }

        $live = $this->subscriptions->liveFor($subscriber);
        if ($live !== null) {
            $this->assertCanBuyOver($live, $subscriber, $provider, $period, $now);
        }

        if ($live !== null && $tier !== null && self::changesLiveTier($live, $tier, $now)) {
            throw CheckoutException::tierChangeRequiresSupport((string) $live->tier, $tier);
        }

        // The holders are about to be canceled: they do not count against the pending limit.
        $pending = PaymentOrder::query()
            ->where('subscriber_type', $subscriberType)
            ->where('subscriber_id', $subscriber->id)
            ->where('status', PaymentOrder::STATUS_PENDING)
            ->where('expires_at', '>', $now)
            ->whereKeyNot($holderIds)
            ->count();

        if ($pending >= $maxPending) {
            throw CheckoutException::tooManyPending($maxPending);
        }

        if ($offer !== null) {
            // 3. The offer row: still open now that every holder is locked (a holder paid while we
            // waited has redeemed it); no holder is mid-payment at the provider.
            /** @var Offer|null $locked */
            $locked = Offer::query()->whereKey($offer->id)->lockForUpdate()->first();
            if ($locked === null || ! $locked->isOpenAt($now)) {
                throw CheckoutException::offerNotApplicable();
            }

            foreach ($holders as $holder) {
                if ($this->offers->isBeingPaid($holder, $now)) {
                    throw CheckoutException::offerBusy();
                }
            }
        }

        $order = PaymentOrder::query()->create([
            'token' => Str::random(32),
            'subscriber_type' => $subscriberType,
            'subscriber_id' => $subscriber->id,
            'plan' => $plan->value,
            'tier' => $tier,
            'period' => $period,
            'provider' => $provider->value,
            'amount' => $amount,
            'list_amount' => $listAmount,
            'currency' => $currency,
            'offer_id' => $offer?->id,
            'status' => PaymentOrder::STATUS_PENDING,
            'expires_at' => $now->addMinutes($ttl),
            'created_via' => $via,
            'meta' => $subscriber instanceof Learner ? ['learner_locale' => $subscriber->interface_locale] : [],
            // Who is buying, as of now (docs/03 §2.27): what still names the payer after the learner is deleted for good.
            ...PayerSnapshot::of($subscriber)->toColumns(),
        ]);

        // The discount moved: the previous holders are closed (their tokens are refused by every
        // provider pre-check from now on; a charge already in flight is still honoured — PaymentApplier).
        $this->offers->cancelHolders($holders, PaymentOrder::CANCEL_REASON_OFFER_MOVED, ['offer_moved_to_order_id' => $order->id], $now);

        $this->events->record(
            ProductEventName::CheckoutStarted,
            // `locale` (the learner's interface language, a snapshot) and `placement` segment the Pro funnel (docs/13 §5.1); null for a center.
            ['payment_order_id' => $order->id, 'plan' => $plan->value, 'tier' => $tier, 'period' => $period, 'provider' => $provider->value, 'currency' => $currency, 'amount' => $amount, 'discount_pct' => $offer?->discount_pct, 'via' => $via, 'subscriber_type' => $subscriberType, 'locale' => $subscriber instanceof Learner ? $subscriber->interface_locale : null, 'placement' => $placement?->value],
            learner: $subscriber instanceof Learner ? $subscriber : null,
        );

        return $order;
    }

    /**
     * What the subscriber can buy right now (GET /billing/catalog): priced items per currency
     * with an enabled, supporting provider; the open offer; a summary of the live subscription.
     */
    public function catalog(Learner|Organization $subscriber, ?CarbonImmutable $now = null): BillingCatalog
    {
        $now ??= CarbonImmutable::now();
        ['currencies' => $currencies, 'providers' => $providerKeys] = $this->sellingProviders(SubscriptionService::subscriberType($subscriber));

        $offer = null;
        $items = [];

        if ($subscriber instanceof Learner) {
            $periodOffers = $this->offers->applicableForPeriods($subscriber, Plan::Pro, BillingPeriods::keys(), $now);

            foreach (BillingPeriods::keys() as $period) {
                $listPrices = [];
                $prices = [];
                $periodOffer = $periodOffers[$period] ?? null;

                foreach (array_keys($currencies) as $currency) {
                    $list = $this->configuredPrice(Plan::Pro, $period, (string) $currency);
                    if ($list === null) {
                        continue;
                    }
                    $listPrices[$currency] = $list;
                    $prices[$currency] = $periodOffer === null ? $list : $this->offers->apply($periodOffer, $list, (string) $currency);
                }

                if ($prices !== []) {
                    $items[] = ['plan' => Plan::Pro->value, 'tier' => null, 'period' => $period, 'days' => BillingPeriods::days($period), 'prices' => $prices, 'list_prices' => $listPrices, 'saving_pct' => 0];
                    $offer ??= $periodOffer;
                }
            }
        } else {
            foreach (OrgTiers::keys() as $tier) {
                foreach (BillingPeriods::forOrganizations() as $period) {
                    $prices = [];
                    foreach (array_keys($currencies) as $currency) {
                        $price = OrgTiers::price($tier, $period, (string) $currency);
                        if ($price !== null) {
                            $prices[$currency] = $price;
                        }
                    }
                    if ($prices !== []) {
                        $items[] = ['plan' => Plan::Pro->value, 'tier' => $tier, 'period' => $period, 'days' => BillingPeriods::days($period), 'prices' => $prices, 'list_prices' => $prices, 'saving_pct' => 0];
                    }
                }
            }
        }

        $live = $this->subscriptions->liveFor($subscriber);

        return new BillingCatalog(
            items: self::withSavings($items),
            providers: $providerKeys,
            offer: $offer === null ? null : ['kind' => $offer->kind, 'discount_pct' => $offer->discount_pct, 'period' => $offer->period, 'expires_at' => CarbonImmutable::instance($offer->expires_at)->toIso8601String()],
            subscription: $live === null ? null : self::summarize($live, $now),
        );
    }

    /**
     * Whether there is anything to sell to a learner at all: some enabled provider that serves learners settles in a currency in
     * which some period of Pro has a list price. It is the STATIC part of {@see catalog()} (docs/19 K5): the providers and the
     * prices come from config alone, so it costs no query and no learner - what the paywall of `/me` needs, without the personal
     * part (the learner's offers and live subscription, which are never shared). It deliberately has no Redis key of its own: it is
     * a handful of config reads, cheaper than the round trip a cache would take.
     */
    public function canSellToLearners(): bool
    {
        $currencies = array_keys($this->sellingProviders('learner')['currencies']);

        foreach (BillingPeriods::keys() as $period) {
            foreach ($currencies as $currency) {
                if ($this->configuredPrice(Plan::Pro, $period, (string) $currency) !== null) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The enabled providers that can settle for this kind of subscriber and the currencies they settle in (config alone).
     *
     * @return array{currencies: array<string, true>, providers: list<string>}
     */
    private function sellingProviders(string $subscriberType): array
    {
        $currencies = [];
        $providerKeys = [];
        foreach ($this->providers->enabled() as $provider) {
            $currency = $provider->currency();
            if ($currency !== null && $this->providers->for($provider)->supports($subscriberType, $currency)) {
                $currencies[$currency] = true;
                $providerKeys[] = $provider->value;
            }
        }

        return ['currencies' => $currencies, 'providers' => $providerKeys];
    }

    /**
     * Scheduler (`billing:expire-orders`, every 15 min): pending orders past `expires_at` become
     * `expired`. A single UPDATE, no subject locks (docs/13 §3 rule 1); an order that a webhook
     * is applying at the same instant is row-locked by the applier and re-read after this UPDATE.
     *
     * Stars orders are swept late ("Реализация 2A.8", H7): their deadline is enforced by the pre_checkout guard
     * (`order_expired`), and the window between an answered pre_checkout and `successful_payment` must never
     * find the order already `expired` — the same order also carries every later renewal of the subscription.
     * Only a pending one older than `expires_at` + {@see self::STARS_SWEEP_GRACE_DAYS} days is closed: pre_checkout has
     * refused it since `expires_at`, so no payment can still be in flight (and PaymentApplier credits one anyway).
     */
    public function expirePending(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();

        // A provider transaction that is still open and younger than ITS provider's timeout (Payme: 12 h,
        // Click: `transaction_timeout_ms`) keeps its order payable: the money may already be on its way to
        // PerformTransaction / Complete (docs/13 §4.2, §4.3).
        $swept = PaymentOrder::query()
            ->where('status', PaymentOrder::STATUS_PENDING)
            ->where('expires_at', '<=', $now)
            ->where('provider', '!=', SubscriptionProvider::TelegramStars->value)
            ->withoutOpenProviderTransaction(ProviderTransactionTimeout::openSinceByProvider($now))
            ->update(['status' => PaymentOrder::STATUS_EXPIRED, 'updated_at' => $now]);

        return $swept + PaymentOrder::query()
            ->where('status', PaymentOrder::STATUS_PENDING)
            ->where('provider', SubscriptionProvider::TelegramStars->value)
            ->where('expires_at', '<=', $now->subDays(self::STARS_SWEEP_GRACE_DAYS))
            ->update(['status' => PaymentOrder::STATUS_EXPIRED, 'updated_at' => $now]);
    }

    /** The order behind a provider's payload / account id; the token is compared as a string, never as an id. */
    public function findByToken(string $token): ?PaymentOrder
    {
        if ($token === '' || strlen($token) > 32) {
            return null;
        }

        /** @var PaymentOrder|null $order */
        $order = PaymentOrder::query()->where('token', $token)->first();

        return $order;
    }

    /**
     * Live-subscription summary for the catalog and `/me.entitlement.renewal`.
     *
     * @return array{status: string, provider: string, plan: string, ends_at: string|null, auto_renew: bool, can_cancel: bool, can_resume: bool, perpetual: bool}
     */
    public static function summarize(Subscription $live, CarbonImmutable $now): array
    {
        $provider = SubscriptionProvider::tryFrom($live->provider);
        $autoRenewing = $provider !== null && AutoRenewal::renews($live);
        $ends = $live->current_period_ends_at === null ? null : CarbonImmutable::instance($live->current_period_ends_at);

        return [
            'status' => $live->status,
            'provider' => $live->provider,
            'plan' => $live->plan,
            'ends_at' => SubscriptionLiveness::liveUntil($live)?->toIso8601String(),
            'auto_renew' => $autoRenewing && $live->status === SubscriptionStatus::Active->value,
            'can_cancel' => $autoRenewing && $live->status === SubscriptionStatus::Active->value,
            'can_resume' => $live->status === SubscriptionStatus::Canceled->value && ($ends === null || $ends->greaterThan($now)),
            // Pro without an end date: nothing to buy (checkout answers `already_perpetual`), the screens hide the buy buttons.
            'perpetual' => $ends === null && SubscriptionLiveness::isLive($live, $now),
        ];
    }

    /** @throws CheckoutException price_not_configured | invalid_tier */
    private function listPrice(Learner|Organization $subscriber, Plan $plan, ?string $tier, string $period, string $currency): int
    {
        if ($subscriber instanceof Organization) {
            if ($tier === null || ! OrgTiers::exists($tier)) {
                throw CheckoutException::invalidTier($tier);
            }

            return OrgTiers::price($tier, $period, $currency) ?? throw CheckoutException::priceNotConfigured("tier {$tier} / {$period} in {$currency}");
        }

        return $this->configuredPrice($plan, $period, $currency) ?? throw CheckoutException::priceNotConfigured("{$plan->value} / {$period} in {$currency}");
    }

    private function configuredPrice(Plan $plan, string $period, string $currency): ?int
    {
        $price = config("billing.prices.{$plan->value}.{$period}.{$currency}");

        return is_numeric($price) && (int) $price > 0 ? (int) $price : null;
    }

    /**
     * What a live subscription forbids buying on top of it (docs/13 §4.4, "Реализация 2A.8"):
     *
     *   - a renewing Stars subscription (`active` / `past_due`) forbids EVERY new order, the same provider
     *     included: Payme / Click on top would leave Telegram charging with no way to stop it, a second Stars
     *     month would open a second Telegram subscription (`checkout_conflict`);
     *   - a learner's perpetual grant leaves nothing to buy (`already_perpetual`);
     *   - a Stars subscription (month) on top of a PAID period that ends later than
     *     `billing.stars.subscribe_window_days` from now is refused (`subscribe_too_early`): Telegram's first charge
     *     starts its own 30 days at once. Payme / Click and a one-off Stars quarter / year extend from the end and stay allowed.
     *     On top of a period nobody paid for - the welcome trial, a promo code, a reward, a manual grant with an end - a Stars
     *     month is allowed from the first day (owner's decision docs/31 §5г): SubscriptionService::applyCharge carries the rest
     *     of the gift past every period of that Telegram subscription (`meta.stars.grant_carry_seconds`), nothing is lost.
     *
     * @throws CheckoutException checkout_conflict | already_perpetual | subscribe_too_early
     */
    private function assertCanBuyOver(Subscription $live, Learner|Organization $subscriber, SubscriptionProvider $provider, string $period, CarbonImmutable $now): void
    {
        if (AutoRenewal::isRunning($live, $now)) {
            throw CheckoutException::conflict($live->provider);
        }

        if (! ($subscriber instanceof Learner) || ! SubscriptionLiveness::isLive($live, $now)) {
            return;
        }

        if ($live->current_period_ends_at === null) {
            throw CheckoutException::alreadyPerpetual();
        }

        $ends = CarbonImmutable::instance($live->current_period_ends_at);
        $window = max(0, (int) config('billing.stars.subscribe_window_days', 7));

        // A gift period (not paid: trial / promo / reward / manual) is carried past the paid one, so there is nothing to protect.
        $paidPeriod = SubscriptionProvider::tryFrom($live->provider)?->isPaid() ?? true;

        if ($paidPeriod && $provider === SubscriptionProvider::TelegramStars && $period === 'month' && $ends->greaterThan($now->addDays($window))) {
            throw CheckoutException::subscribeTooEarly($ends, $window);
        }
    }

    /**
     * docs/13 §6.5 (2B.8): while an organization's subscription is live, an online order may only
     * RENEW its tier — a different tier would re-label the whole prepaid period (12 months of Tutor
     * + 1 month of Center M would become 13 months of Center M; a prepaid Center M + 1 month of Tutor
     * would lose 270 seats at once). A change of tariff goes through the platform (`grantManual`).
     * A live row without a tier (an old grant) and a row whose period has already run out (not yet
     * swept by `subscriptions:expire`) have nothing to protect.
     */
    public static function changesLiveTier(Subscription $live, string $tier, CarbonImmutable $now): bool
    {
        return $live->tier !== null
            && $live->tier !== $tier
            && SubscriptionLiveness::isLive($live, $now);
    }

    /**
     * Each item's saving versus the month of the same plan / tier (BillingPeriods::savingPct, from the list prices the catalog
     * sells in): 0 for the month and for a period without a month to compare with.
     *
     * @param  list<array{plan: string, tier: string|null, period: string, days: int, prices: array<string, int>, list_prices: array<string, int>, saving_pct: int}>  $items
     * @return list<array{plan: string, tier: string|null, period: string, days: int, prices: array<string, int>, list_prices: array<string, int>, saving_pct: int}>
     */
    private static function withSavings(array $items): array
    {
        $months = [];
        foreach ($items as $item) {
            if ($item['period'] === BillingPeriods::MONTH) {
                $months[$item['tier'] ?? ''] = $item['list_prices'];
            }
        }

        foreach ($items as $i => $item) {
            $items[$i]['saving_pct'] = BillingPeriods::savingPct($item['period'], $item['list_prices'], $months[$item['tier'] ?? ''] ?? []);
        }

        return $items;
    }

    private function lockSubject(Learner|Organization $subscriber): void
    {
        $query = $subscriber instanceof Organization
            ? Organization::query()->whereKey($subscriber->id)
            : Learner::withTrashed()->whereKey($subscriber->id);

        $query->lockForUpdate()->value('id');
    }
}
