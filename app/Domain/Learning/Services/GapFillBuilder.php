<?php

declare(strict_types=1);

namespace App\Domain\Learning\Services;

use App\Domain\Content\Support\Phrase;
use App\Domain\Learning\DTO\GapFill;
use App\Domain\Practice\DTO\MaterialWord;
use App\Models\Word;
use Illuminate\Container\Attributes\Scoped;

/**
 * Masks the word in its example for the gap-fill exercise (docs/13 §2.5, docs/06 §4.3).
 *
 * Every occurrence of the word or one of its regular forms — `+s`, `+es`, `+ed`, `+d`, `+ing`,
 * `y → ies / ied`, `e → ing` — is matched as a whole word, case-insensitively, and replaced by
 * {@see MASK}; the first matched form (as written in the example) is what the learner has to type.
 * No example, or the word not in it (irregular form, a paraphrase) → null, and the selector
 * falls back to another exercise. Pure: the same word always gives the same mask.
 *
 * A phrase (docs/35 §3.3 b, docs/06 §16) is masked in ITSELF, not in its example: its key word `meta.phrase.gap`, exactly once, as it
 * stands in the phrase, no inflected forms ({@see forCard()}, {@see inPhrase()}).
 */
#[Scoped]
final class GapFillBuilder
{
    public const MASK = '____';

    public function build(Word $word): ?GapFill
    {
        return $this->forCard($word);
    }

    /**
     * The gap of a card: a phrase masks its key word in the phrase itself (the example plays no part); any other word is masked in the
     * example of this serve (`$example`, else `words.example`). Null - no gap-fill for this card.
     */
    public function forCard(Word $word, ?string $example = null): ?GapFill
    {
        if (Phrase::isPhraseWord($word)) {
            return $this->inPhrase($word->word, Phrase::gapOf($word->getAttribute('meta')));
        }

        return $this->fromText($word->word, $example ?? $word->example);
    }

    /** The phrase with its key word masked (the game reads its words as {@see MaterialWord}); null without a valid key word. */
    public function inPhrase(string $phrase, ?string $gap): ?GapFill
    {
        $masked = $gap === null ? null : Phrase::mask($phrase, $gap, self::MASK);

        return $masked === null ? null : new GapFill($masked[0], $masked[1]);
    }

    /** The same mask from the texts alone (the game reads the words of a run as {@see MaterialWord}, not as models). */
    public function fromText(string $word, ?string $example): ?GapFill
    {
        $example = trim((string) $example);
        $base = trim($word);
        if ($example === '' || $base === '') {
            return null;
        }

        $forms = array_map(static fn (string $f): string => preg_quote($f, '/'), $this->forms($base));
        // Longest first: "walked" must not be matched as "walk" + "ed".
        usort($forms, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        $pattern = '/(?<![\p{L}\p{N}])(?:'.implode('|', $forms).')(?![\p{L}\p{N}])/iu';
        $expected = null;
        $masked = preg_replace_callback($pattern, static function (array $m) use (&$expected): string {
            $expected ??= $m[0];

            return self::MASK;
        }, $example);
        if ($masked === null || $expected === null) {
            return null;
        }

        return new GapFill($masked, $expected);
    }

    /**
     * The base word and its regular inflections.
     *
     * @return list<string>
     */
    public function forms(string $base): array
    {
        $forms = [$base, $base.'s', $base.'es', $base.'ed', $base.'d', $base.'ing'];

        $last = mb_substr($base, -1);
        $stem = mb_substr($base, 0, -1);
        if ($last === 'y' && $stem !== '') {
            $forms[] = $stem.'ies';
            $forms[] = $stem.'ied';
        }
        if ($last === 'e' && $stem !== '') {
            $forms[] = $stem.'ing';
        }

        return array_values(array_unique($forms));
    }
}
