<?php

declare(strict_types=1);

namespace App\Filament\Resources\BroadcastResource\Pages;

use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Services\BroadcastLauncher;
use App\Domain\Broadcasts\Services\BroadcastReport;
use App\Filament\Concerns\RequiresActiveAdmin;
use App\Filament\Resources\BroadcastResource;
use App\Models\AuditLog;
use App\Models\Broadcast;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;

/**
 * The status of an announcement (docs/41 §2.6, B5): the head (status, launch, finish, the source post of a forward), the reason of a
 * stop in words (from the audit record `broadcast.cancelled`), and the deliveries of the learners' private chats and of the groups
 * apart - recipients, sent, skipped, blocked the bot / the bot was removed, errors, unknown, still waiting ({@see BroadcastReport}).
 * The numbers do not count test sends; after `broadcasts:prune` they are the snapshot it wrote. While the status is `sending` the page
 * refreshes itself.
 *
 * Active admin only, on every request ({@see RequiresActiveAdmin}) and by `BroadcastPolicy::view`. Statements do not grow with the
 * deliveries: one grouped statement for the numbers, one read of the audit for a stopped announcement.
 */
class ViewBroadcast extends Page
{
    use InteractsWithRecord;
    use RequiresActiveAdmin;

    protected static string $resource = BroadcastResource::class;

    protected string $view = 'filament.pages.broadcast-status';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(Gate::allows('view', $this->record), 403);
    }

    public static function canAccess(array $parameters = []): bool
    {
        return self::isActiveAdmin();
    }

    public function broadcast(): Broadcast
    {
        /** @var Broadcast */
        return $this->getRecord();
    }

    public function getTitle(): string
    {
        return __('admin.broadcasts.titles.view', ['title' => $this->broadcast()->title]);
    }

    /** @return array{at: string, learners: array{recipients: int, statuses: array<string, int>}, groups: array{recipients: int, statuses: array<string, int>}} */
    public function totals(): array
    {
        return app(BroadcastReport::class)->totals($this->broadcast());
    }

    /** The words for why the announcement was stopped, or null when it was not. */
    public function stopReason(): ?string
    {
        $broadcast = $this->broadcast();
        if ($broadcast->status !== BroadcastStatus::Cancelled) {
            return null;
        }

        $meta = AuditLog::query()
            ->where('action', BroadcastLauncher::AUDIT_CANCELLED)
            ->where('entity_type', Broadcast::class)
            ->where('entity_id', $broadcast->id)
            ->latest('id')
            ->value('meta');
        $meta = is_string($meta) ? json_decode($meta, true) : $meta;
        $reason = is_array($meta) && is_string($meta['reason'] ?? null) ? $meta['reason'] : 'admin';

        $key = 'admin.broadcasts.view.reasons.'.$reason;

        return (string) __(Lang::has($key) ? $key : 'admin.broadcasts.view.reasons.unknown');
    }

    /** Whether the page keeps refreshing: the announcement is going out. */
    public function refreshing(): bool
    {
        return $this->broadcast()->status === BroadcastStatus::Sending;
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label(__('admin.broadcasts.actions.back'))
                ->icon('heroicon-o-pencil-square')
                ->color('gray')
                ->url(fn (): string => BroadcastResource::getUrl('edit', ['record' => $this->broadcast()])),
        ];
    }
}
