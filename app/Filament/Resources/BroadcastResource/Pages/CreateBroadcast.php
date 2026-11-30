<?php

declare(strict_types=1);

namespace App\Filament\Resources\BroadcastResource\Pages;

use App\Domain\Broadcasts\Exceptions\BroadcastEditException;
use App\Domain\Broadcasts\Services\BroadcastEditor;
use App\Filament\Resources\BroadcastResource;
use App\Filament\Resources\Support\AdminErrors;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

class CreateBroadcast extends CreateRecord
{
    protected static string $resource = BroadcastResource::class;

    public function getTitle(): string
    {
        return __('admin.broadcasts.titles.create');
    }

    /**
     * A draft is written by BroadcastEditor (the checks of the server, the creator).
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        try {
            return app(BroadcastEditor::class)->create($data, $user);
        } catch (BroadcastEditException $e) {
            Notification::make()->title(AdminErrors::text('broadcasts', $e->reason))->danger()->send();
            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }

    protected function getRedirectUrl(): string
    {
        return BroadcastResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
