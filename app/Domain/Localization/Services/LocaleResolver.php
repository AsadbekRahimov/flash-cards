<?php

declare(strict_types=1);

namespace App\Domain\Localization\Services;

use App\Models\Learner;
use App\Models\TelegramGroup;
use App\Models\TrainingSession;
use Illuminate\Container\Attributes\Scoped;

/**
 * Decides which interface language (ru / uz) a bot message is written in.
 *
 * The resolver never touches the process-wide locale (queue workers are
 * long-lived): callers pass the result as the explicit `$locale` argument of
 * `__()` / `trans_choice()`.
 *
 *   - learner (DM, reminders): `learners.interface_locale` if supported, else default
 *   - group chat:              `telegram_groups.meta['locale']` if supported, else default
 *   - teacher:                 default
 */
#[Scoped]
final class LocaleResolver
{
    /** @return list<string> */
    public function supported(): array
    {
        $supported = [];
        foreach ((array) config('localization.supported', []) as $locale) {
            if (is_string($locale) && $locale !== '') {
                $supported[] = $locale;
            }
        }

        return $supported !== [] ? $supported : ['ru'];
    }

    public function isSupported(?string $locale): bool
    {
        return $locale !== null && in_array($locale, $this->supported(), true);
    }

    public function fallback(): string
    {
        $fallback = config('localization.fallback');

        return is_string($fallback) && $this->isSupported($fallback)
            ? $fallback
            : $this->supported()[0];
    }

    public function default(): string
    {
        $default = config('localization.default');

        return is_string($default) && $this->isSupported($default)
            ? $default
            : $this->fallback();
    }

    /**
     * Maps a Telegram `language_code` (IETF tag such as `uz`, `uz-UZ`, `ru`,
     * `en-GB`) to a supported locale by its primary subtag.
     */
    public function fromLanguageCode(?string $languageCode): string
    {
        if ($languageCode === null || trim($languageCode) === '') {
            return $this->default();
        }

        $primary = strtolower(preg_split('/[-_]/', trim($languageCode), 2)[0] ?? '');

        return $this->isSupported($primary) ? $primary : $this->default();
    }

    /**
     * Picks the first supported locale from a quality-ordered list of
     * `Accept-Language` tags (as returned by `Request::getLanguages()`), by
     * primary subtag; the default locale if none is supported.
     *
     * @param  array<array-key, string>  $languages
     */
    public function fromAcceptLanguage(array $languages): string
    {
        foreach ($languages as $tag) {
            $primary = strtolower(preg_split('/[-_]/', trim($tag), 2)[0] ?? '');

            if ($this->isSupported($primary)) {
                return $primary;
            }
        }

        return $this->default();
    }

    public function forLearner(Learner $learner): string
    {
        return $this->isSupported($learner->interface_locale)
            ? $learner->interface_locale
            : $this->fromLanguageCode($learner->language_code);
    }

    public function forGroup(TelegramGroup $group): string
    {
        $locale = $group->meta['locale'] ?? null;

        return is_string($locale) && $this->isSupported($locale)
            ? $locale
            : $this->default();
    }

    /**
     * Language of a training card: the group's locale in a group session (the whole class sees the same
     * language), the learner's own one in a personal session.
     */
    public function forTrainingSession(TrainingSession $session, Learner $learner): string
    {
        if ($session->mode === TrainingSession::MODE_GROUP_LESSON) {
            $session->loadMissing('group');
            if ($session->group !== null) {
                return $this->forGroup($session->group);
            }
        }

        return $this->forLearner($learner);
    }

    public function forTeacher(): string
    {
        return $this->default();
    }
}
