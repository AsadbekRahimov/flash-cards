<?php

declare(strict_types=1);

namespace App\Filament\Resources\BroadcastResource\Support;

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Broadcasts\Services\BroadcastEditor;
use App\Domain\Broadcasts\Services\BroadcastLauncher;
use App\Domain\Broadcasts\Services\BroadcastTestSender;
use App\Filament\Resources\BroadcastResource;
use App\Filament\Resources\Support\AdminErrors;
use App\Filament\Resources\Support\AdminLabels;
use App\Models\Broadcast;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;

/**
 * The life of an announcement on its edit page (docs/41 §4.1, B4). Each action is authorized by `BroadcastPolicy::run` (active admin)
 * and asks its service, which decides under the row lock whatever the button showed: a second click or a second administrator find
 * the new status and change nothing.
 *
 *  - «Отправить себе» ({@see BroadcastTestSender}) - the saved announcement to the administrator's own Telegram; disabled without a
 *    linked account; for a forward it also checks the channel;
 *  - «Запустить» ({@see BroadcastLauncher::launch()}) - with a confirmation that names the numbers of recipients (counted on the click);
 *  - «Остановить рассылку» ({@see BroadcastLauncher::cancel()}) - what was not sent yet is not sent;
 *  - «Статус рассылки», «Удалить» (a draft only, {@see BroadcastEditor::delete()}).
 */
final class BroadcastRunActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::status(), self::testSend(), self::launch(), self::cancel(), self::delete()];
    }

    public static function status(): Action
    {
        return Action::make('status')
            ->label(__('admin.broadcasts.actions.status'))
            ->icon('heroicon-o-chart-bar')
            ->color('gray')
            ->visible(fn (Broadcast $record): bool => BroadcastResource::launched($record))
            ->url(fn (Broadcast $record): string => BroadcastResource::getUrl('view', ['record' => $record]));
    }

    public static function testSend(): Action
    {
        return Action::make('testSend')
            ->label(__('admin.broadcasts.actions.test'))
            ->icon('heroicon-o-paper-airplane')
            ->color('gray')
            ->authorize('run')
            ->visible(fn (Broadcast $record): bool => ! BroadcastResource::finished($record))
            ->disabled(fn (): bool => self::admin()?->telegram_user_id === null)
            ->tooltip(fn (): ?string => self::admin()?->telegram_user_id === null ? (string) __('admin.broadcasts.actions.test_no_telegram') : null)
            ->modalHeading(__('admin.broadcasts.actions.test_heading'))
            ->modalDescription(__('admin.broadcasts.actions.test_help'))
            ->modalSubmitActionLabel(__('admin.broadcasts.actions.test_submit'))
            ->schema([
                Forms\Components\Select::make('locale')
                    ->label(__('admin.broadcasts.fields.test_locale'))
                    ->options(AdminLabels::options('polls.locale', ['ru', 'uz']))
                    ->default('ru')
                    ->selectablePlaceholder(false)
                    ->required(),
            ])
            ->action(function (Broadcast $record, array $data): void {
                $admin = self::admin();
                if ($admin === null) {
                    return;
                }

                try {
                    $delivery = app(BroadcastTestSender::class)->send($record, $admin, (string) ($data['locale'] ?? 'ru'));
                } catch (BroadcastLaunchException $e) {
                    Notification::make()->title(AdminErrors::text('broadcasts', $e->reason))->danger()->send();

                    return;
                }

                $status = $delivery->status;
                Notification::make()
                    ->title(__('admin.broadcasts.notifications.test.'.$status->value, ['code' => (string) $delivery->error_code]))
                    ->status($status === BroadcastDeliveryStatus::Sent ? 'success' : 'danger')
                    ->send();
            });
    }

    public static function launch(): Action
    {
        return Action::make('launch')
            ->label(__('admin.broadcasts.actions.launch'))
            ->icon('heroicon-o-rocket-launch')
            ->color('success')
            ->authorize('run')
            ->visible(fn (Broadcast $record): bool => $record->status === BroadcastStatus::Draft)
            ->requiresConfirmation()
            ->modalHeading(__('admin.broadcasts.actions.launch_heading'))
            // Counted when the dialog opens: two statements on a click, not on every render of the page.
            ->modalDescription(function (Broadcast $record): string {
                $counts = BroadcastResource::recipientCounts($record->to_learners, $record->audience, $record->to_groups);
                $none = (string) __('admin.broadcasts.actions.launch_none');

                return (string) __('admin.broadcasts.actions.launch_help', [
                    'learners' => $record->to_learners ? (string) $counts['learners'] : $none,
                    'groups' => $record->to_groups ? (string) $counts['groups'] : $none,
                ]);
            })
            ->modalSubmitActionLabel(__('admin.broadcasts.actions.launch_submit'))
            ->action(function (Broadcast $record, Action $action): void {
                $admin = self::admin();
                if ($admin === null) {
                    return;
                }

                try {
                    $launched = app(BroadcastLauncher::class)->launch($record, $admin);
                } catch (BroadcastLaunchException $e) {
                    Notification::make()->title(AdminErrors::text('broadcasts', $e->reason))->danger()->send();

                    return;
                }

                Notification::make()
                    ->title(__($launched ? 'admin.broadcasts.notifications.launched' : 'admin.broadcasts.notifications.unchanged', ['count' => (int) $record->fresh()?->recipient_count]))
                    ->status($launched ? 'success' : 'warning')
                    ->send();

                $action->redirect(BroadcastResource::getUrl($launched ? 'view' : 'edit', ['record' => $record]));
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label(__('admin.broadcasts.actions.cancel'))
            ->icon('heroicon-o-stop-circle')
            ->color('danger')
            ->authorize('run')
            ->visible(fn (Broadcast $record): bool => $record->status === BroadcastStatus::Sending)
            ->requiresConfirmation()
            ->modalHeading(__('admin.broadcasts.actions.cancel_heading'))
            ->modalDescription(__('admin.broadcasts.actions.cancel_help'))
            ->action(function (Broadcast $record, Action $action): void {
                $admin = self::admin();
                if ($admin === null) {
                    return;
                }

                $done = app(BroadcastLauncher::class)->cancel($record, $admin);
                Notification::make()
                    ->title(__($done ? 'admin.broadcasts.notifications.cancelled' : 'admin.broadcasts.notifications.unchanged'))
                    ->status($done ? 'success' : 'warning')
                    ->send();

                $action->redirect(BroadcastResource::getUrl($done ? 'view' : 'edit', ['record' => $record]));
            });
    }

    public static function delete(): Action
    {
        return Action::make('delete')
            ->label(__('admin.broadcasts.actions.delete'))
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->authorize('delete')
            ->visible(fn (Broadcast $record): bool => $record->status === BroadcastStatus::Draft)
            ->requiresConfirmation()
            ->modalHeading(__('admin.broadcasts.actions.delete_heading'))
            ->action(function (Broadcast $record, Action $action): void {
                $done = app(BroadcastEditor::class)->delete($record);
                Notification::make()
                    ->title(__($done ? 'admin.broadcasts.notifications.deleted' : 'admin.broadcasts.notifications.unchanged'))
                    ->status($done ? 'success' : 'warning')
                    ->send();

                if ($done) {
                    $action->redirect(BroadcastResource::getUrl('index'));
                }
            });
    }

    private static function admin(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
