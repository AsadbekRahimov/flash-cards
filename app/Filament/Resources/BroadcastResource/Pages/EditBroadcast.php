<?php

declare(strict_types=1);

namespace App\Filament\Resources\BroadcastResource\Pages;

use App\Domain\Broadcasts\Exceptions\BroadcastEditException;
use App\Domain\Broadcasts\Services\BroadcastEditor;
use App\Filament\Resources\BroadcastResource;
use App\Filament\Resources\BroadcastResource\Support\BroadcastRunActions;
use App\Filament\Resources\Support\AdminErrors;
use App\Models\Broadcast;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

/**
 * The form of an announcement and its life: «Статус рассылки», «Отправить себе», «Запустить», «Остановить рассылку», «Удалить» (a
 * draft) - {@see BroadcastRunActions}. Saving goes through BroadcastEditor, which refuses on the server what a launched
 * announcement may not change.
 */
class EditBroadcast extends EditRecord
{
    protected static string $resource = BroadcastResource::class;

    public function getTitle(): string
    {
        /** @var Broadcast $broadcast */
        $broadcast = $this->getRecord();

        return __('admin.broadcasts.titles.edit', ['title' => $broadcast->title]);
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return BroadcastRunActions::all();
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Broadcast $record */
        try {
            return app(BroadcastEditor::class)->update($record, $data);
        } catch (BroadcastEditException $e) {
            Notification::make()->title(AdminErrors::text('broadcasts', $e->reason))->danger()->send();
            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }
}
