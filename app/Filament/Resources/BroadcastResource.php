<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Broadcasts\Enums\BroadcastKind;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Services\BroadcastDeliverySender;
use App\Domain\Broadcasts\Services\BroadcastEditor;
use App\Domain\Broadcasts\Services\BroadcastGroupQuery;
use App\Domain\Broadcasts\Services\BroadcastMessenger;
use App\Domain\Broadcasts\Support\BroadcastButton;
use App\Domain\Polls\Services\PollAudienceQuery;
use App\Domain\Telegram\Support\TelegramText;
use App\Filament\Resources\BroadcastResource\Pages;
use App\Filament\Resources\Support\AdminLabels;
use App\Filament\Resources\Support\AdminNumbers;
use App\Filament\Resources\Support\AdminTable;
use App\Models\Broadcast;
use App\Policies\BroadcastPolicy;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Announcements in the bot (docs/41 §4.1, B4): the administrator's own message or a channel post forwarded, to the learners' private
 * chats and/or the groups with the bot. Active platform admin only ({@see BroadcastPolicy}); not in `/org`.
 *
 * The form is a draft until the launch: the kind (a switch that shows its own fields), the text in both languages, the picture, the
 * one URL button, or the link to a post; who gets it (learners, groups) and the learners' audience as in a poll. Its fields go to
 * {@see BroadcastEditor}, which refuses on the server what may not change any more (after the launch only the title) - the disabled
 * fields here are the display of the same rule.
 *
 * The preview is the text and the button a recipient reads in each language, built in memory from the form ({@see BroadcastMessenger});
 * the numbers of recipients are counted only on the button «Посчитать получателей» and in the launch dialog ({@see recipientCounts()}:
 * one statement for the learners, one for the groups) - never per keystroke. The test send, the launch, the stop and the delete are the
 * header actions of the edit page ({@see Pages\EditBroadcast}), the delivery numbers are their own page ({@see Pages\ViewBroadcast}).
 *
 * The list reads only the narrow columns of `broadcasts` (no text, no snapshot); no statement per row.
 */
class BroadcastResource extends Resource
{
    protected static ?string $model = Broadcast::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    // Next to the polls (40).
    protected static ?int $navigationSort = 41;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.broadcasts.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.broadcasts.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.broadcasts.plural');
    }

    /** The kind, the texts, the picture, the button, the source, the recipients and the audience no longer change. */
    public static function launched(?Broadcast $record): bool
    {
        return $record !== null && $record->status !== BroadcastStatus::Draft;
    }

    public static function finished(?Broadcast $record): bool
    {
        return $record !== null && in_array($record->status, [BroadcastStatus::Sent, BroadcastStatus::Cancelled], true);
    }

    public static function form(Schema $schema): Schema
    {
        $locked = fn (?Broadcast $record): bool => self::launched($record);
        $isMessage = fn (Get $get): bool => ($get('kind') ?? BroadcastKind::Message->value) === BroadcastKind::Message->value;
        $isForward = fn (Get $get): bool => $get('kind') === BroadcastKind::Forward->value;
        $maxKb = max(1, (int) config('broadcasts.image_max_kb', 5120));

        return $schema->components([
            Section::make(__('admin.broadcasts.sections.content'))
                ->description(fn (?Broadcast $record): ?string => self::launched($record) ? (string) __('admin.broadcasts.sections.locked') : null)
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('title')
                        ->label(__('admin.broadcasts.fields.title'))
                        ->helperText(__('admin.broadcasts.fields.title_help'))
                        ->required()
                        ->maxLength(BroadcastEditor::TITLE_MAX)
                        ->columnSpanFull(),
                    Forms\Components\Select::make('kind')
                        ->label(__('admin.broadcasts.fields.kind'))
                        ->options(AdminLabels::options('broadcasts.kind', array_map(static fn (BroadcastKind $k): string => $k->value, BroadcastKind::cases())))
                        ->default(BroadcastKind::Message->value)
                        ->selectablePlaceholder(false)
                        ->required()
                        ->live()
                        ->disabled($locked)
                        ->columnSpanFull(),
                    Forms\Components\Textarea::make('text.ru')
                        ->label(__('admin.broadcasts.fields.text_ru'))
                        ->helperText(__('admin.broadcasts.fields.text_help', ['limit' => TelegramText::MESSAGE_LIMIT, 'caption' => TelegramText::CAPTION_LIMIT]))
                        ->required($isMessage)
                        ->maxLength(TelegramText::MESSAGE_LIMIT)
                        ->rows(6)
                        ->visible($isMessage)
                        ->disabled($locked),
                    Forms\Components\Textarea::make('text.uz')
                        ->label(__('admin.broadcasts.fields.text_uz'))
                        ->helperText(__('admin.broadcasts.fields.text_help', ['limit' => TelegramText::MESSAGE_LIMIT, 'caption' => TelegramText::CAPTION_LIMIT]))
                        ->required($isMessage)
                        ->maxLength(TelegramText::MESSAGE_LIMIT)
                        ->rows(6)
                        ->visible($isMessage)
                        ->disabled($locked),
                    Forms\Components\FileUpload::make('image_path')
                        ->label(__('admin.broadcasts.fields.image'))
                        ->helperText(__('admin.broadcasts.fields.image_help', ['mb' => AdminNumbers::decimal($maxKb / 1024, 1, true)]))
                        ->disk(BroadcastDeliverySender::imageDisk())
                        ->directory(BroadcastDeliverySender::imageDirectory())
                        ->visibility('private')
                        ->acceptedFileTypes(array_keys(BroadcastEditor::IMAGE_TYPES))
                        ->maxSize($maxKb)
                        // The stored name is never the uploader's: 40 random characters and the extension of the checked type.
                        ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::random(40).'.'.(BroadcastEditor::IMAGE_TYPES[(string) $file->getMimeType()] ?? 'jpg'))
                        ->visible($isMessage)
                        ->disabled($locked)
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('button.label.ru')
                        ->label(__('admin.broadcasts.fields.button_label_ru'))
                        ->helperText(__('admin.broadcasts.fields.button_help', ['label' => BroadcastButton::LABEL_MAX]))
                        ->maxLength(BroadcastButton::LABEL_MAX)
                        ->visible($isMessage)
                        ->disabled($locked),
                    Forms\Components\TextInput::make('button.label.uz')
                        ->label(__('admin.broadcasts.fields.button_label_uz'))
                        ->maxLength(BroadcastButton::LABEL_MAX)
                        ->visible($isMessage)
                        ->disabled($locked),
                    Forms\Components\TextInput::make('button.url')
                        ->label(__('admin.broadcasts.fields.button_url'))
                        ->maxLength(BroadcastButton::URL_MAX)
                        ->visible($isMessage)
                        ->disabled($locked)
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('source_url')
                        ->label(__('admin.broadcasts.fields.source_url'))
                        ->helperText(__('admin.broadcasts.fields.source_help'))
                        ->required($isForward)
                        ->maxLength(255)
                        ->visible($isForward)
                        ->disabled($locked)
                        ->columnSpanFull(),
                ]),
            Section::make(__('admin.broadcasts.sections.recipients'))
                ->key('recipientsSection')
                ->description(__('admin.broadcasts.sections.recipients_help'))
                ->columns(2)
                ->headerActions([
                    Action::make('countRecipients')
                        ->label(__('admin.broadcasts.actions.count'))
                        ->icon('heroicon-o-users')
                        ->color('gray')
                        ->action(function (Get $get): void {
                            $audience = $get('audience');
                            $counts = self::recipientCounts((bool) $get('to_learners'), is_array($audience) ? $audience : null, (bool) $get('to_groups'));

                            Notification::make()
                                ->title(__('admin.broadcasts.notifications.recipients', $counts))
                                ->info()
                                ->send();
                        }),
                ])
                ->schema([
                    Forms\Components\Toggle::make('to_learners')
                        ->label(__('admin.broadcasts.fields.to_learners'))
                        ->default(true)
                        ->live()
                        ->disabled($locked),
                    Forms\Components\Toggle::make('to_groups')
                        ->label(__('admin.broadcasts.fields.to_groups'))
                        ->helperText(__('admin.broadcasts.fields.groups_help'))
                        ->default(false)
                        ->disabled($locked),
                ]),
            Section::make(__('admin.broadcasts.sections.audience'))
                ->description(__('admin.broadcasts.sections.audience_help'))
                ->columns(2)
                ->visible(fn (Get $get): bool => (bool) ($get('to_learners') ?? true))
                ->schema([
                    Forms\Components\Select::make('audience.plan')
                        ->label(__('admin.polls.fields.plan'))
                        ->options(AdminLabels::options('polls.plan', ['all', 'free', 'pro']))
                        ->default('all')
                        ->selectablePlaceholder(false)
                        ->required()
                        ->disabled($locked),
                    Forms\Components\CheckboxList::make('audience.locales')
                        ->label(__('admin.polls.fields.locales'))
                        ->helperText(__('admin.polls.fields.empty_means_all'))
                        ->options(AdminLabels::options('polls.locale', ['ru', 'uz']))
                        ->columns(2)
                        ->disabled($locked),
                    Forms\Components\Select::make('audience.course_ids')
                        ->label(__('admin.polls.fields.courses'))
                        ->helperText(__('admin.polls.fields.empty_means_all'))
                        ->multiple()
                        ->options(fn (): array => PollResource::courseOptions())
                        ->disabled($locked),
                    Forms\Components\Select::make('audience.region_codes')
                        ->label(__('admin.polls.fields.regions'))
                        ->helperText(__('admin.polls.fields.regions_help'))
                        ->multiple()
                        ->options(fn (): array => PollResource::regionOptions())
                        ->disabled($locked),
                    Forms\Components\Toggle::make('audience.onboarded_only')
                        ->label(__('admin.polls.fields.onboarded_only'))
                        ->default(true)
                        ->disabled($locked),
                ]),
            Section::make(__('admin.broadcasts.sections.preview'))
                ->description(__('admin.broadcasts.sections.preview_help'))
                ->columns(2)
                ->collapsible()
                ->schema([
                    Text::make(fn (Get $get): string => self::preview($get, 'ru')),
                    Text::make(fn (Get $get): string => self::preview($get, 'uz')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return AdminTable::bounded($table)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->select([
                'id', 'title', 'kind', 'status', 'recipient_count', 'launched_at', 'created_at',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.broadcasts.columns.id'))->sortable(),
                Tables\Columns\TextColumn::make('title')->label(__('admin.broadcasts.fields.title'))->searchable()->limit(60),
                Tables\Columns\TextColumn::make('kind')
                    ->label(__('admin.broadcasts.columns.kind'))
                    ->formatStateUsing(fn (BroadcastKind $state): string => AdminLabels::value('broadcasts.kind', $state->value)),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('admin.broadcasts.columns.status'))
                    ->badge()
                    ->formatStateUsing(fn (BroadcastStatus $state): string => AdminLabels::value('broadcasts.status', $state->value))
                    ->color(fn (BroadcastStatus $state): string => match ($state) {
                        BroadcastStatus::Draft => 'gray',
                        BroadcastStatus::Sending => 'warning',
                        BroadcastStatus::Sent => 'success',
                        BroadcastStatus::Cancelled => 'danger',
                    }),
                Tables\Columns\TextColumn::make('recipient_count')->label(__('admin.broadcasts.columns.recipients'))->placeholder('—')->numeric(),
                Tables\Columns\TextColumn::make('launched_at')->label(__('admin.broadcasts.columns.launched_at'))->dateTime()->placeholder('—')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.broadcasts.columns.created_at'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('admin.broadcasts.columns.status'))
                    ->options(AdminLabels::options('broadcasts.status', array_map(static fn (BroadcastStatus $s): string => $s->value, BroadcastStatus::cases()))),
            ])
            ->emptyStateHeading(__('admin.broadcasts.empty'))
            ->recordActions([
                Actions\EditAction::make(),
                Action::make('status')
                    ->label(__('admin.broadcasts.actions.status'))
                    ->icon('heroicon-o-chart-bar')
                    ->color('gray')
                    ->visible(fn (Broadcast $record): bool => self::launched($record))
                    ->url(fn (Broadcast $record): string => self::getUrl('view', ['record' => $record])),
            ])
            ->defaultSort('id', 'desc');
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBroadcasts::route('/'),
            'create' => Pages\CreateBroadcast::route('/create'),
            'edit' => Pages\EditBroadcast::route('/{record}/edit'),
            'view' => Pages\ViewBroadcast::route('/{record}/status'),
        ];
    }

    /**
     * Who the announcement would reach now, by the same definitions the launch inserts by: the learners of the audience
     * ({@see PollAudienceQuery::count()}, one statement) and the groups with the bot ({@see BroadcastGroupQuery::count()}, one
     * statement); 0 without the statement for a kind that is not ticked.
     *
     * @param  array<string, mixed>|null  $audience
     * @return array{learners: int, groups: int}
     */
    public static function recipientCounts(bool $toLearners, ?array $audience, bool $toGroups): array
    {
        return [
            'learners' => $toLearners ? app(PollAudienceQuery::class)->count($audience) : 0,
            'groups' => $toGroups ? app(BroadcastGroupQuery::class)->count() : 0,
        ];
    }

    /** What a recipient reads in `$locale`, from the form as it is now (nothing is read or written). */
    private static function preview(Get $get, string $locale): string
    {
        $head = mb_strtoupper($locale).': ';

        if ($get('kind') === BroadcastKind::Forward->value) {
            return $head.__('admin.broadcasts.fields.preview_forward', ['url' => trim((string) ($get('source_url') ?? '')) ?: '—']);
        }

        $broadcast = new Broadcast;
        $broadcast->forceFill(['text' => (array) ($get('text') ?? [])]);
        $text = app(BroadcastMessenger::class)->text($broadcast, $locale);

        $button = '';
        try {
            $parsed = BroadcastButton::from($get('button'));
            $button = $parsed === null ? '' : "\n[".$parsed->label($locale).']';
        } catch (InvalidArgumentException) {
            // A half-filled button: the save says what is wrong, the preview shows none.
        }

        return $head.($text === '' ? '—' : $text).$button
            .' ('.__('admin.broadcasts.fields.preview_length', ['n' => TelegramText::length($text)]).')';
    }
}
