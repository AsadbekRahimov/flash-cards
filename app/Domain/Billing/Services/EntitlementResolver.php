<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\DTO\Entitlement;
use App\Domain\Billing\Enums\Plan;
use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Billing\Support\SubscriptionLiveness;
use App\Domain\Operations\Support\PureCache;
use App\Domain\Twa\Services\MeProfileCache;
use App\Models\Learner;
use App\Models\Organization;
use App\Models\Subscription;
use App\Models\TelegramGroup;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Effective plan of a learner (docs/12 §5.1, sponsor rule changed in 2B.1 — docs/13 §1.3, §2.3):
 *
 *   max by rank of { Free,
 *                    the learner's own live subscription,
 *                    a live subscription of any active organization where the
 *                    learner holds a SEAT (organization_members: active, seated) }.
 *
 * Group membership no longer grants anything by itself: a group of an organization
 * creates the organization membership (GroupMembershipService -> joinFromGroup), and
 * the seat — limited by `subscriptions.seats_limit` — is what sponsors.
 *
 * Ties are broken by the later end (perpetual wins), then personal over sponsor,
 * so "Pro until X" shown to the learner is the latest date that is actually true.
 *
 * Cached per learner (config('billing.cache_ttl')) under a *versioned* key
 * "entitlement:learner:{id}:v{n}", where n is the integer at
 * "entitlement:ver:{id}" (missing = 0). forget*() does not delete the snapshot:
 * it increments the version, so the key every later reader looks at is a new
 * one. A read that computed its snapshot from pre-write data and only writes it
 * after the invalidation lands on the *old* key, which nobody reads any more —
 * the delete-then-put race of a plain forget() cannot resurrect stale data
 * (docs/12 §5.2). Old snapshots simply age out with the TTL.
 *
 * Two stores (docs/19 §4): the snapshots are a pure cache and live on the
 * evicting instance ({@see PureCache}) — a lost snapshot is recomputed. The
 * version key has no TTL and lives on the default, non-evicting store: were it
 * evicted, readers would fall back to v0 and could serve a stale snapshot (Pro
 * after a refund) for up to one TTL, so it must never be on the evicting instance.
 *
 * The version is the learner's cache version at large: the `/me` profile snapshot
 * ({@see MeProfileCache}, docs/19 K9) keys itself by it too,
 * so a forget*() here invalidates that snapshot as well, and a write that changes what
 * `/me` shows of the subscription (the renewal reminder marker) calls forget() even
 * though the plan itself does not change.
 *
 * A cached snapshot whose own end has passed is recomputed on read, so a plan
 * never outlives its subscription even if the scheduler is late. Every write
 * that changes the inputs calls forget*(): SubscriptionService, PromoCodeService,
 * OrganizationMembershipService (join / leave / seat changes),
 * GroupMembershipService::join/leave, TelegramGroupObserver (organization_id /
 * status), OrganizationObserver (status) — docs/12 §5.2.
 */
#[Scoped]
final class EntitlementResolver
{
    public const CACHE_KEY_PREFIX = 'entitlement:learner:';

    public const VERSION_KEY_PREFIX = 'entitlement:ver:';

    private const FORGET_CHUNK = 500;

    public function for(Learner $learner, ?CarbonImmutable $now = null): Entitlement
    {
        $now ??= CarbonImmutable::now();
        // The version is read once, *before* resolve(): a forget() that happens
        // while we compute bumps it, and our put() below goes to the dead key.
        $key = self::cacheKey($learner->id);

        $cached = PureCache::store()->get($key);
        if (is_array($cached)) {
            /** @var array<string, mixed> $cached */
            $entitlement = Entitlement::fromArray($cached);

            if ($entitlement->isCurrentAt($now)) {
                return $entitlement;
            }
        }

        $entitlement = $this->resolve($learner, $now);
        PureCache::store()->put($key, $entitlement->toArray(), $this->ttl());

        return $entitlement;
    }

    /** Uncached computation. */
    public function resolve(Learner $learner, ?CarbonImmutable $now = null): Entitlement
    {
        $now ??= CarbonImmutable::now();
        $best = Entitlement::free();

        foreach ($this->liveCandidates($learner, $now) as $candidate) {
            if ($this->beats($candidate, $best)) {
                $best = $candidate;
            }
        }

        return $best;
    }

    /** Invalidates by bumping the learner's cache version (see the class docblock). */
    public function forget(Learner|int $learner): void
    {
        self::bumpVersion($learner instanceof Learner ? $learner->id : $learner);
    }

    /** @param iterable<int> $learnerIds */
    public function forgetMany(iterable $learnerIds): void
    {
        $ids = [];
        foreach ($learnerIds as $id) {
            $ids[$id] = true;
        }

        foreach (array_keys($ids) as $id) {
            self::bumpVersion($id);
        }
    }

    /** Drops the cache of every active member of the organization (`organization_members`, seated or waitlisted). */
    public function forgetOrganization(Organization|int $organization): void
    {
        $organizationId = $organization instanceof Organization ? $organization->id : $organization;

        $this->forgetLearnerIds(
            DB::table('organization_members as gm')
                ->where('gm.organization_id', $organizationId)
                ->where('gm.status', 'active'),
        );
    }

    /**
     * Drops the cache of every active member of the group (its organization or status changed).
     * Since 2B.1 the group row is not an input of the plan any more; kept for the observers,
     * whose organization hooks run after this.
     */
    public function forgetGroup(TelegramGroup|int $group): void
    {
        $groupId = $group instanceof TelegramGroup ? $group->id : $group;

        $this->forgetLearnerIds(
            DB::table('group_members as gm')
                ->where('gm.telegram_group_id', $groupId)
                ->where('gm.status', 'active'),
        );
    }

    /**
     * Paywall settings for API responses (docs/12 §5.4): the support contact is
     * null when BILLING_SUPPORT_CONTACT is empty so clients can hide the sentence.
     *
     * @return array{mode:string, contact:string|null}
     */
    public function paywall(): array
    {
        $contact = trim((string) config('billing.paywall.contact', ''));

        return [
            'mode' => (string) config('billing.paywall.mode', 'coming_soon'),
            'contact' => $contact === '' ? null : $contact,
        ];
    }

    /** The key the *current* version of the learner's snapshot lives under. */
    public static function cacheKey(int $learnerId): string
    {
        return self::CACHE_KEY_PREFIX.$learnerId.':v'.self::version($learnerId);
    }

    public static function versionKey(int $learnerId): string
    {
        return self::VERSION_KEY_PREFIX.$learnerId;
    }

    public static function version(int $learnerId): int
    {
        return (int) Cache::get(self::versionKey($learnerId), 0);
    }

    private static function bumpVersion(int $learnerId): void
    {
        Cache::increment(self::versionKey($learnerId));
    }

    /** @return list<Entitlement> */
    private function liveCandidates(Learner $learner, CarbonImmutable $now): array
    {
        // docs/13 §2.3: a seat in an active organization. Must stay in step with PaidSubscriptionQuery::sponsorFor().
        $sponsorIds = DB::table('organization_members as om')
            ->join('organizations as o', 'o.id', '=', 'om.organization_id')
            ->where('om.learner_id', $learner->id)
            ->where('om.status', 'active')
            ->where('om.seat_state', 'seated')
            ->where('o.status', 'active')
            ->select('om.organization_id');

        $subscriptions = Subscription::query()
            ->whereIn('status', SubscriptionStatus::liveValues())
            ->where(function ($q) use ($learner, $sponsorIds): void {
                $q->where(fn ($own) => $own->where('subscriber_type', 'learner')->where('subscriber_id', $learner->id))
                    ->orWhere(fn ($sponsor) => $sponsor->where('subscriber_type', 'organization')->whereIn('subscriber_id', $sponsorIds));
            })
            ->orderBy('id')
            ->get();

        $candidates = [];

        foreach ($subscriptions as $subscription) {
            if (! SubscriptionLiveness::isLive($subscription, $now)) {
                continue;
            }

            $plan = Plan::tryFrom($subscription->plan);
            if ($plan === null) {
                continue; // a plan key removed from config no longer grants anything
            }

            $source = $subscription->subscriber_type === 'organization'
                ? Entitlement::sponsorSource($subscription->subscriber_id)
                : Entitlement::SOURCE_SUBSCRIPTION;

            $candidates[] = Entitlement::fromPlan($plan, $source, SubscriptionLiveness::liveUntil($subscription), $subscription->id);
        }

        return $candidates;
    }

    private function beats(Entitlement $candidate, Entitlement $current): bool
    {
        if ($candidate->plan->rank() !== $current->plan->rank()) {
            return $candidate->plan->rank() > $current->plan->rank();
        }

        // Same rank: the later end wins (null = perpetual beats any date) ...
        if ($candidate->until === null xor $current->until === null) {
            return $candidate->until === null;
        }

        if ($candidate->until !== null && $current->until !== null && ! $candidate->until->equalTo($current->until)) {
            return $candidate->until->greaterThan($current->until);
        }

        // ... and on an exact tie a personal subscription over a sponsor's.
        return $candidate->source === Entitlement::SOURCE_SUBSCRIPTION && $current->source !== Entitlement::SOURCE_SUBSCRIPTION;
    }

    private function forgetLearnerIds(Builder $members): void
    {
        $members
            ->select('gm.learner_id')
            ->distinct()
            ->orderBy('gm.learner_id')
            ->chunk(self::FORGET_CHUNK, function ($rows): void {
                foreach ($rows as $row) {
                    self::bumpVersion((int) $row->learner_id);
                }
            });
    }

    private function ttl(): int
    {
        return max(1, (int) config('billing.cache_ttl', 300));
    }
}
