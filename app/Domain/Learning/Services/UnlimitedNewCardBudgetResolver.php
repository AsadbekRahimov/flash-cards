<?php

declare(strict_types=1);

namespace App\Domain\Learning\Services;

use App\Domain\Billing\DTO\Entitlement;
use App\Domain\Learning\Contracts\NewCardBudgetResolver;
use App\Domain\Learning\Support\NewCardBudget;
use App\Models\Learner;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;

/** No limit on new cards. Not bound in production (`NewWordQuota` is, task 1.4b); for tests and tooling. */
#[Scoped]
final class UnlimitedNewCardBudgetResolver implements NewCardBudgetResolver
{
    public function budgetFor(Learner $learner, CarbonImmutable $now, ?Entitlement $entitlement = null): NewCardBudget
    {
        return NewCardBudget::unlimited();
    }
}
