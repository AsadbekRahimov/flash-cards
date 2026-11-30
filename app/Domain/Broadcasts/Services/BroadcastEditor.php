<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Enums\BroadcastKind;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Exceptions\BroadcastEditException;
use App\Domain\Broadcasts\Support\BroadcastButton;
use App\Domain\Broadcasts\Support\PostLink;
use App\Domain\Learners\Support\Regions;
use App\Domain\Polls\Support\PollAudience;
use App\Domain\Telegram\Support\TelegramText;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use App\Models\Course;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * The form of an announcement in `/admin` (docs/41 §4.1, B3): the one place that writes `broadcasts` from it.
 *
 * What may change depends on the status, checked under the row lock (`broadcasts FOR UPDATE`, the lock of
 * {@see BroadcastLauncher::launch()} too), so a form opened on a draft and saved after someone launched it is refused:
 *  - `draft` - everything;
 *  - anything else - the internal title only: the broadcast reads the kind, the texts, the picture, the button, the source, the
 *    recipients and the audience in every batch, so any of them in the data with a value other than the stored one is refused
 *    ({@see BroadcastEditException::LOCKED}) - not only hidden by the form.
 *
 * By kind: `message` - the text in both languages (within Telegram's limit: the caption's with a picture, the message's without),
 * an optional picture and an optional button (all three fields or none, {@see BroadcastButton::from()}); `forward` - the link to a
 * channel post ({@see PostLink::parse()}) and nothing else: a text, a picture or a button on a forward is refused. At least one of
 * the learners and the groups is ticked; the audience of the learners is a poll's ({@see PollAudience}).
 *
 * The picture is a file the form stored on the private disk ({@see BroadcastDeliverySender::imageDisk()}, `broadcasts/<40 random
 * characters>.jpg|png`, the name never from the uploader): the form checks the type and the size of the upload, this checks the
 * stored file again (path, type by its content, size) and that no other announcement has it. A new picture drops `image_file_id`
 * (Telegram's id of the old one); the replaced file is deleted after the commit unless an announcement still refers to it.
 *
 * A change of the CONTENT of a draft (the kind, a text, the picture, the button, the source post - {@see contentChanged()}) deletes
 * its test deliveries in the same transaction: the launch ({@see BroadcastLauncher}) needs a test send that reached with the content
 * as it is now, not one of an earlier version (a channel the bot is not in, a button URL Telegram rejects). A new title, other
 * recipients or another audience keep the test sends.
 */
#[Scoped]
final class BroadcastEditor
{
    public const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

    public const TITLE_MAX = 120;

    /** The fields that no longer change after the launch. */
    private const LOCKED = ['kind', 'text', 'image_path', 'button', 'source_url', 'to_learners', 'to_groups', 'audience'];

    /**
     * @param  array<string, mixed>  $data  the form: title, kind, text{ru,uz}, image_path, button{label{ru,uz}, url}, source_url, to_learners,
     *                                      to_groups, audience{plan, locales, course_ids, region_codes, onboarded_only}
     *
     * @throws BroadcastEditException
     */
    public function create(array $data, User $by): Broadcast
    {
        $values = $this->draftValues($data);

        return Broadcast::query()->create([...$values, 'status' => BroadcastStatus::Draft, 'created_by_user_id' => $by->id])->refresh();
    }

    /**
     * @param  array<string, mixed>  $data  as in {@see create()}; after the launch only `title` may differ
     *
     * @throws BroadcastEditException
     */
    public function update(Broadcast $broadcast, array $data): Broadcast
    {
        $replaced = null;

        DB::transaction(function () use ($broadcast, $data, &$replaced): void {
            /** @var Broadcast $locked */
            $locked = Broadcast::query()->whereKey($broadcast->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BroadcastStatus::Draft) {
                $values = $this->draftValues($data, $locked);
                if ($values['image_path'] !== $locked->image_path) {
                    $values['image_file_id'] = null;
                    $replaced = $locked->image_path;
                }
                // A new link is a new channel: the numeric id of the old one (`source_chat_id`) is not the new one's.
                if ($values['source_chat'] !== $locked->source_chat) {
                    $values['source_chat_id'] = null;
                }

                // What the recipients get changed: the test sends so far proved another message. The launch needs a new one.
                if (self::contentChanged($locked, $values)) {
                    BroadcastDelivery::query()->where('broadcast_id', $locked->id)->where('is_test', true)->delete();
                }

                $locked->forceFill($values)->save();

                return;
            }

            $this->assertUnchanged($locked, $data);
            $locked->forceFill(['title' => $this->title($data['title'] ?? $locked->title)])->save();
        });

        DB::afterCommit(function () use ($replaced): void {
            if (is_string($replaced) && $replaced !== '') {
                self::deleteImageIfUnused($replaced);
            }
        });

        return $broadcast->refresh();
    }

    /** A draft goes with its test deliveries (cascade) and its picture. */
    public function delete(Broadcast $broadcast): bool
    {
        $image = null;
        $deleted = DB::transaction(function () use ($broadcast, &$image): bool {
            /** @var Broadcast|null $locked */
            $locked = Broadcast::query()->whereKey($broadcast->id)->lockForUpdate()->first();
            if ($locked === null || $locked->status !== BroadcastStatus::Draft) {
                return false;
            }

            $image = $locked->image_path;

            return (bool) $locked->delete();
        });

        if ($deleted && is_string($image) && $image !== '') {
            self::deleteImageIfUnused($image);
        }

        return $deleted;
    }

    /**
     * Deletes a picture of the private disk unless an announcement still refers to it. The form never gives two announcements one
     * file ({@see image()} refuses a path another one has), so this is the second line: a file is never taken from under one.
     */
    public static function deleteImageIfUnused(string $path): bool
    {
        if (Broadcast::query()->where('image_path', $path)->exists()) {
            return false;
        }

        return Storage::disk(BroadcastDeliverySender::imageDisk())->delete($path);
    }

    /**
     * Every field of a draft, checked.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function draftValues(array $data, ?Broadcast $current = null): array
    {
        $title = $this->title($data['title'] ?? '');
        $kind = BroadcastKind::tryFrom(is_string($data['kind'] ?? null) ? $data['kind'] : BroadcastKind::Message->value)
            ?? throw BroadcastEditException::because(BroadcastEditException::KIND);

        $toLearners = (bool) ($data['to_learners'] ?? true);
        $toGroups = (bool) ($data['to_groups'] ?? false);
        if (! $toLearners && ! $toGroups) {
            throw BroadcastEditException::because(BroadcastEditException::RECIPIENTS);
        }

        $content = $kind === BroadcastKind::Forward ? $this->forwardContent($data) : $this->messageContent($data, $current);

        return [
            'title' => $title,
            'kind' => $kind,
            ...$content,
            'to_learners' => $toLearners,
            'to_groups' => $toGroups,
            'audience' => $this->audience($data['audience'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function messageContent(array $data, ?Broadcast $current): array
    {
        $image = $this->image($data['image_path'] ?? null, $current);
        $text = $this->text($data['text'] ?? null, $image !== null);

        try {
            $button = BroadcastButton::from($data['button'] ?? null)?->toArray();
        } catch (InvalidArgumentException) {
            throw BroadcastEditException::because(BroadcastEditException::BUTTON);
        }

        return [
            'text' => $text,
            'image_path' => $image,
            'button' => $button,
            'source_url' => null,
            'source_chat' => null,
            'source_message_id' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function forwardContent(array $data): array
    {
        $texts = self::texts($data['text'] ?? null);
        $image = self::firstPath($data['image_path'] ?? null);

        // A button half filled is still a button on a forward.
        $button = self::buttonOf($data['button'] ?? null) !== null;

        if ($texts['ru'] !== '' || $texts['uz'] !== '' || ($image !== null && $image !== '') || $button) {
            throw BroadcastEditException::because(BroadcastEditException::FORWARD_CONTENT);
        }

        $url = $data['source_url'] ?? null;
        $link = is_string($url) ? PostLink::parse($url) : null;
        if ($link === null) {
            throw BroadcastEditException::because(BroadcastEditException::SOURCE);
        }

        return [
            'text' => null,
            'image_path' => null,
            'button' => null,
            'source_url' => trim((string) $url),
            'source_chat' => $link->chat,
            'source_message_id' => $link->messageId,
        ];
    }

    /**
     * Whether the saved values change what a recipient gets: the kind, a text, the picture, the button, the source post (by the channel
     * and the message id, not by the spelling of the link). The title, the recipients and the audience are not content.
     *
     * @param  array<string, mixed>  $values  of {@see draftValues()}
     */
    private static function contentChanged(Broadcast $current, array $values): bool
    {
        return $values['kind'] !== $current->kind
            || self::texts($values['text']) !== self::texts($current->text)
            || ($values['image_path'] ?: null) !== ($current->image_path ?: null)
            || self::buttonOf($values['button']) !== self::buttonOf($current->button)
            || $values['source_chat'] !== $current->source_chat
            || $values['source_message_id'] !== $current->source_message_id;
    }

    /**
     * Refuses a field of a launched announcement that would change (the form does not send them; a crafted request might).
     *
     * @param  array<string, mixed>  $data
     */
    private function assertUnchanged(Broadcast $broadcast, array $data): void
    {
        foreach (self::LOCKED as $field) {
            // Absent, or the empty container of disabled nested fields the form leaves behind (`text: []`, `audience: []`).
            if (! array_key_exists($field, $data) || $data[$field] === []) {
                continue;
            }

            $same = match ($field) {
                'kind' => $data['kind'] === $broadcast->kind->value,
                'text' => self::texts($data['text']) === self::texts($broadcast->text),
                'image_path' => (self::firstPath($data['image_path']) ?: null) === $broadcast->image_path,
                'button' => self::buttonOf($data['button']) === self::buttonOf($broadcast->button),
                'source_url' => trim(is_string($data['source_url']) ? $data['source_url'] : '') === trim((string) $broadcast->source_url),
                'to_learners' => (bool) $data['to_learners'] === $broadcast->to_learners,
                'to_groups' => (bool) $data['to_groups'] === $broadcast->to_groups,
                'audience' => PollAudience::from(is_array($data['audience']) ? $data['audience'] : null)->toArray() === PollAudience::from($broadcast->audience)->toArray(),
            };

            if (! $same) {
                throw BroadcastEditException::because(BroadcastEditException::LOCKED);
            }
        }
    }

    private function title(mixed $title): string
    {
        $title = trim(is_string($title) ? $title : '');
        if ($title === '' || mb_strlen($title) > self::TITLE_MAX) {
            throw BroadcastEditException::because(BroadcastEditException::TITLE);
        }

        return $title;
    }

    /** @return array{ru: string, uz: string} */
    private function text(mixed $text, bool $withPicture): array
    {
        $texts = self::texts($text);
        $limit = $withPicture ? TelegramText::CAPTION_LIMIT : TelegramText::MESSAGE_LIMIT;

        foreach ($texts as $one) {
            if ($one === '' || ! TelegramText::fits($one, $limit)) {
                throw BroadcastEditException::because(BroadcastEditException::TEXT);
            }
        }

        return $texts;
    }

    /**
     * The stored picture of the form: under the broadcast directory with the name the upload gave it, a JPEG / PNG by its content,
     * within the size, and no other announcement's file - a crafted path to another one's picture would let the delete of this
     * draft remove it.
     */
    private function image(mixed $path, ?Broadcast $current): ?string
    {
        $path = self::firstPath($path);

        if ($path === null || $path === '') {
            return null;
        }

        if (! is_string($path)) {
            throw BroadcastEditException::because(BroadcastEditException::IMAGE);
        }

        if ($path === $current?->image_path) {
            return $path;
        }

        $disk = Storage::disk(BroadcastDeliverySender::imageDisk());
        $pattern = '~\A'.preg_quote(BroadcastDeliverySender::imageDirectory(), '~').'/[A-Za-z0-9]{40}\.(jpg|png)\z~';
        $maxBytes = max(1, (int) config('broadcasts.image_max_kb', 5120)) * 1024;

        if (preg_match($pattern, $path, $m) !== 1 || ! $disk->exists($path)) {
            throw BroadcastEditException::because(BroadcastEditException::IMAGE);
        }

        if (Broadcast::query()->where('image_path', $path)->when($current !== null, fn ($q) => $q->whereKeyNot($current?->id))->exists()) {
            throw BroadcastEditException::because(BroadcastEditException::IMAGE);
        }

        $type = $disk->mimeType($path);
        if (! is_string($type) || (self::IMAGE_TYPES[$type] ?? null) !== $m[1] || $disk->size($path) > $maxBytes) {
            throw BroadcastEditException::because(BroadcastEditException::IMAGE);
        }

        return $path;
    }

    /** @return array<string, mixed> */
    private function audience(mixed $audience): array
    {
        $raw = is_array($audience) ? $audience : [];
        $normalized = PollAudience::from($raw);

        $given = static fn (string $key): int => is_array($raw[$key] ?? null) ? count(array_filter($raw[$key], static fn ($v): bool => $v !== null && $v !== '')) : 0;

        if (count($normalized->locales) !== $given('locales') || array_diff($normalized->locales, ['ru', 'uz']) !== []
            || count($normalized->regionCodes) !== $given('region_codes') || array_filter($normalized->regionCodes, static fn (string $code): bool => ! Regions::isValid($code)) !== []
            || count($normalized->courseIds) !== $given('course_ids')
            || ($normalized->courseIds !== [] && Course::query()->whereIn('id', $normalized->courseIds)->count() !== count($normalized->courseIds))
            || (isset($raw['plan']) && $raw['plan'] !== $normalized->plan)
        ) {
            throw BroadcastEditException::because(BroadcastEditException::AUDIENCE);
        }

        return $normalized->toArray();
    }

    /** The path of the upload field (a `FileUpload` may hold a one-element array). */
    private static function firstPath(mixed $path): mixed
    {
        return is_array($path) ? (array_values($path)[0] ?? null) : $path;
    }

    /** @return array{label: array{ru: string, uz: string}, url: string}|null|false false = set but wrong */
    private static function buttonOf(mixed $button): array|null|false
    {
        try {
            return BroadcastButton::from($button)?->toArray();
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /** @return array{ru: string, uz: string} */
    private static function texts(mixed $texts): array
    {
        $texts = is_array($texts) ? $texts : [];

        return [
            'ru' => trim(is_string($texts['ru'] ?? null) ? $texts['ru'] : ''),
            'uz' => trim(is_string($texts['uz'] ?? null) ? $texts['uz'] : ''),
        ];
    }
}
