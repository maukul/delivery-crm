<?php

namespace Tests\Support\Ui;

/**
 * Finds interface text written directly in Vue templates instead of translation keys.
 *
 * Text is the content of elements and the literal values of attributes that people see or hear:
 * the accessible name, the tooltip, the placeholder and the alternative text of an image.
 */
final class UntranslatedTextScanner
{
    /**
     * Attributes whose literal value is shown or read out; bound ones such as `:title` are skipped.
     *
     * @var list<string>
     */
    private const array TEXT_ATTRIBUTES = ['aria-label', 'title', 'placeholder', 'alt', 'label'];

    /**
     * Language codes, which stay the same in every interface language.
     *
     * @var list<string>
     */
    private const array LOCALE_CODES = ['uk', 'ru', 'en'];

    /**
     * An opening, closing or self-closing tag with its attributes.
     */
    private const string TAG = '~<(?<closing>/)?(?<name>[A-Za-z][\w.:-]*)(?<attributes>(?:\s+[^\s"\'<>/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'<>]+))?)*)\s*/?>~';

    /**
     * An attribute with a quoted value.
     */
    private const string ATTRIBUTE = '~(?<=\s)(?<name>[^\s"\'<>/=]+)\s*=\s*(?<quote>["\'])(?<value>.*?)\k<quote>~s';

    /**
     * Spans removed before scanning: comments and interpolations.
     *
     * @var list<string>
     */
    private const array IGNORED_SPANS = [
        '~<!--.*?-->~s',
        '~\{\{.*?\}\}~s',
    ];

    /**
     * @return list<array{file: string, line: int, match: string}>
     */
    public static function scan(string $file, string $contents): array
    {
        $template = self::template($contents);

        if ($template === null) {
            return [];
        }

        [$source, $baseOffset] = $template;
        $found = [];
        $textStart = 0;

        preg_match_all(self::TAG, $source, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($tags as $tag) {
            [$whole, $offset] = $tag[0];

            $found += self::text(substr($source, $textStart, $offset - $textStart), $textStart);
            $found += self::attributes($tag['attributes'][0], $tag['attributes'][1]);

            $textStart = $offset + strlen($whole);
        }

        $found += self::text(substr($source, $textStart), $textStart);

        ksort($found);

        $findings = [];

        foreach ($found as $offset => $match) {
            $findings[] = [
                'file' => $file,
                'line' => substr_count($contents, "\n", 0, $baseOffset + $offset) + 1,
                'match' => $match,
            ];
        }

        return $findings;
    }

    /**
     * The inside of the top-level `<template>` with ignored spans blanked out, and its offset in the file.
     *
     * @return array{0: string, 1: int}|null
     */
    private static function template(string $contents): ?array
    {
        if (preg_match('~^<template(?:\s[^>]*)?>~m', $contents, $opening, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $start = $opening[0][1] + strlen($opening[0][0]);

        preg_match_all('~^</template>~m', $contents, $closings, PREG_OFFSET_CAPTURE);
        $end = end($closings[0])[1] ?? strlen($contents);

        $source = substr($contents, $start, max(0, $end - $start));

        foreach (self::IGNORED_SPANS as $pattern) {
            $source = (string) preg_replace_callback(
                $pattern,
                fn (array $match): string => (string) preg_replace('/[^\n]/', ' ', $match[0]),
                $source,
            );
        }

        return [$source, $start];
    }

    /**
     * @return array<int, string> the trimmed text by offset, when it is interface text
     */
    private static function text(string $text, int $offset): array
    {
        $trimmed = trim($text);

        if (! self::isInterfaceText($trimmed)) {
            return [];
        }

        return [$offset + strspn($text, " \t\n\r\0\x0B") => (string) preg_replace('/\s+/', ' ', $trimmed)];
    }

    /**
     * @return array<int, string> literal values of text attributes by offset
     */
    private static function attributes(string $attributes, int $offset): array
    {
        preg_match_all(self::ATTRIBUTE, $attributes, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $found = [];

        foreach ($matches as $match) {
            $name = strtolower($match['name'][0]);
            $value = trim($match['value'][0]);

            if (in_array($name, self::TEXT_ATTRIBUTES, true) && self::isInterfaceText($value)) {
                $found[$offset + $match[0][1]] = "{$match['name'][0]}=\"{$value}\"";
            }
        }

        return $found;
    }

    /**
     * Text with letters that is not a language code; numbers, dashes and symbols are not interface text.
     */
    private static function isInterfaceText(string $text): bool
    {
        $text = trim((string) preg_replace('~&(?:[a-zA-Z]+|#\d+|#x[0-9a-fA-F]+);~', ' ', $text));

        if ($text === '' || in_array(strtolower($text), self::LOCALE_CODES, true)) {
            return false;
        }

        return preg_match('/\p{L}/u', $text) === 1;
    }
}
