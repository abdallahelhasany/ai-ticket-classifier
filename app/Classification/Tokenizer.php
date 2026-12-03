<?php

namespace App\Classification;

/**
 * Turns ticket text into model terms: lower-cased words, stop words and numbers removed,
 * simple plural folding. Only English is supported.
 */
final class Tokenizer
{
    private const STOP_WORDS = [
        'the', 'and', 'for', 'are', 'but', 'you', 'your', 'yours', 'our', 'ours', 'was', 'were', 'has', 'have', 'had',
        'with', 'this', 'that', 'these', 'those', 'from', 'into', 'about', 'what', 'when', 'where', 'which', 'who',
        'how', 'why', 'can', 'could', 'would', 'should', 'will', 'shall', 'may', 'might', 'does', 'did', 'done',
        'any', 'all', 'some', 'there', 'their', 'them', 'they', 'then', 'than', 'just', 'also', 'its', 'been',
        'being', 'out', 'off', 'per', 'via', 'too', 'very', 'get', 'got', 'one', 'two', 'three', 'hello', 'hi',
        'dear', 'thanks', 'regards', 'please', 'again', 'still', 'yet', 'while', 'because', 'after', 'before',
        'over', 'under', 'only', 'other', 'another', 'more', 'most', 'much', 'many', 'few', 'each', 'every',
        'because', 'like', 'want', 'need', 'help', 'let', 'know', 'hey', 'team', 'someone', 'something',
    ];

    /** @return array<int, string> every kept term, repeats included */
    public function tokens(string $text): array
    {
        preg_match_all("/[\p{L}\p{N}]+(?:'[\p{L}]+)?/u", mb_strtolower($text), $matches);

        $terms = [];
        foreach ($matches[0] as $word) {
            $word = preg_replace("/'s$/u", '', $word) ?? $word;
            $word = str_replace("'", '', $word);

            if (mb_strlen($word) < 3 || is_numeric($word) || in_array($word, self::STOP_WORDS, true)) {
                continue;
            }

            $terms[] = $this->fold($word);
        }

        return $terms;
    }

    /** @return array<string, int> term => occurrences */
    public function counts(string $text): array
    {
        return array_count_values($this->tokens($text));
    }

    private function fold(string $word): string
    {
        $length = mb_strlen($word);

        if ($length > 4 && str_ends_with($word, 'ies')) {
            return mb_substr($word, 0, -3).'y';
        }
        if ($length > 4 && preg_match('/(?:s|x|z|ch|sh)es$/u', $word)) {
            return mb_substr($word, 0, -2);
        }
        if ($length > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss') && ! str_ends_with($word, 'us')) {
            return mb_substr($word, 0, -1);
        }

        return $word;
    }
}
