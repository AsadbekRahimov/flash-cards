<?php

declare(strict_types=1);

namespace App\Domain\Twa\Services;

use App\Domain\Learners\Services\GroupMembershipService;
use App\Domain\Learners\Services\LearnerRegistrar;
use App\Models\ExamSession;
use App\Models\Learner;
use App\Models\TelegramGroup;
use App\Models\TrainingSession;
use Illuminate\Container\Attributes\Scoped;

/**
 * Maps validated initData to a learner. Identity is the Telegram user alone:
 * a learner is created on the first login (e.g. the web_app button in a group
 * was tapped before any /start in DM). Whether the learner may open a given
 * session is decided on that session's routes (policies), never here — so
 * /auth has no 409 `session_context_required` any more.
 */
#[Scoped]
final class LearnerContextResolver
{
    public function __construct(
        private readonly LearnerRegistrar $registrar,
        private readonly GroupMembershipService $memberships,
    ) {}

    /**
     * A signed Mini App launch can revive a soft-deleted learner only if it started after deletion.
     *
     * @param  array<string, mixed>  $tgUser  `user` object of the validated initData
     * @param  string|null  $contextType  `training` | `exam` (analytics hint only)
     * @return array{0: Learner|null, 1: TelegramGroup|null} the learner and the group of the opened
     *                                                       session — only when the learner is its active member
     */
    public function resolve(array $tgUser, int $authDate, ?string $contextType, ?int $sessionId): array
    {
        $learner = $this->registrar->fromMiniApp($tgUser, $authDate);
        if ($learner === null) {
            return [null, null];
        }

        // `context` is client-supplied: it feeds analytics only for a group the learner really belongs to.
        $group = $this->contextGroup($contextType, $sessionId);
        if ($group !== null && ! $this->memberships->isActiveMember($learner, $group)) {
            $group = null;
        }

        return [$learner, $group];
    }

    private function contextGroup(?string $contextType, ?int $sessionId): ?TelegramGroup
    {
        if ($contextType === null || $sessionId === null) {
            return null;
        }

        $groupId = match ($contextType) {
            'training' => TrainingSession::query()->whereKey($sessionId)->value('telegram_group_id'),
            'exam' => ExamSession::query()->whereKey($sessionId)->value('telegram_group_id'),
            default => null,
        };

        return is_numeric($groupId) ? TelegramGroup::query()->find((int) $groupId) : null;
    }
}
