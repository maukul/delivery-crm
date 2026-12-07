<?php

namespace Tests\Support\DesignSystem;

/**
 * Finds colours written directly in source files instead of design tokens.
 */
final class HardcodedColorScanner
{
    /**
     * Hex colour of 3, 4, 6 or 8 digits not followed by a name character.
     */
    private const string HEX = '#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})(?![0-9a-zA-Z_-])';

    /**
     * CSS properties whose value is a colour, where named colours are reported.
     */
    private const string COLOR_PROPERTIES = '/^(?:color|background(?:-color)?|border(?:-[a-z-]+)?|fill|stroke|outline(?:-color)?)$/i';

    /**
     * Style keys written in JavaScript (camelCase) or as plain properties, whose quoted value is a colour.
     */
    private const string COLOR_KEYS = 'color|background(?:Color)?|border(?:Top|Right|Bottom|Left|Block|Inline)?(?:Start|End)?Color|outlineColor|fill|stroke';

    /**
     * SVG and HTML attributes whose literal value is a colour.
     */
    private const string COLOR_ATTRIBUTES = 'fill|stroke|stop-color|flood-color|lighting-color|color';

    /**
     * Spans removed before scanning: comments, character references, fragment links and URLs.
     *
     * @var list<string>
     */
    private const array IGNORED_SPANS = [
        '~/\*.*?\*/~s',
        '~<!--.*?-->~s',
        '~\{\{--.*?--\}\}~s',
        '~&#(?:\d+|x[0-9a-fA-F]+);~',
        '~url\([^)]*\)~',
        '~href\s*=\s*(["\'])#.*?\1~',
    ];

    /**
     * @var list<string>
     */
    private const array UTILITY_PREFIXES = [
        'bg', 'text', 'border', 'border-t', 'border-r', 'border-b', 'border-l', 'border-x', 'border-y',
        'border-s', 'border-e', 'ring', 'ring-offset', 'inset-ring', 'outline', 'fill', 'stroke',
        'from', 'to', 'via', 'shadow', 'inset-shadow', 'decoration', 'divide', 'accent', 'caret',
        'placeholder',
    ];

    /**
     * @var list<string>
     */
    private const array PALETTE = [
        'slate', 'gray', 'zinc', 'neutral', 'stone', 'red', 'orange', 'amber', 'yellow', 'lime',
        'green', 'emerald', 'teal', 'cyan', 'sky', 'blue', 'indigo', 'violet', 'purple', 'fuchsia',
        'pink', 'rose', 'white', 'black',
    ];

    /**
     * CSS named colours, except the allowed `transparent`, `currentColor` and `inherit`.
     *
     * @var list<string>
     */
    private const array NAMED_COLORS = [
        'aliceblue', 'antiquewhite', 'aqua', 'aquamarine', 'azure', 'beige', 'bisque', 'black',
        'blanchedalmond', 'blue', 'blueviolet', 'brown', 'burlywood', 'cadetblue', 'chartreuse',
        'chocolate', 'coral', 'cornflowerblue', 'cornsilk', 'crimson', 'cyan', 'darkblue', 'darkcyan',
        'darkgoldenrod', 'darkgray', 'darkgreen', 'darkgrey', 'darkkhaki', 'darkmagenta',
        'darkolivegreen', 'darkorange', 'darkorchid', 'darkred', 'darksalmon', 'darkseagreen',
        'darkslateblue', 'darkslategray', 'darkslategrey', 'darkturquoise', 'darkviolet', 'deeppink',
        'deepskyblue', 'dimgray', 'dimgrey', 'dodgerblue', 'firebrick', 'floralwhite', 'forestgreen',
        'fuchsia', 'gainsboro', 'ghostwhite', 'gold', 'goldenrod', 'gray', 'green', 'greenyellow',
        'grey', 'honeydew', 'hotpink', 'indianred', 'indigo', 'ivory', 'khaki', 'lavender',
        'lavenderblush', 'lawngreen', 'lemonchiffon', 'lightblue', 'lightcoral', 'lightcyan',
        'lightgoldenrodyellow', 'lightgray', 'lightgreen', 'lightgrey', 'lightpink', 'lightsalmon',
        'lightseagreen', 'lightskyblue', 'lightslategray', 'lightslategrey', 'lightsteelblue',
        'lightyellow', 'lime', 'limegreen', 'linen', 'magenta', 'maroon', 'mediumaquamarine',
        'mediumblue', 'mediumorchid', 'mediumpurple', 'mediumseagreen', 'mediumslateblue',
        'mediumspringgreen', 'mediumturquoise', 'mediumvioletred', 'midnightblue', 'mintcream',
        'mistyrose', 'moccasin', 'navajowhite', 'navy', 'oldlace', 'olive', 'olivedrab', 'orange',
        'orangered', 'orchid', 'palegoldenrod', 'palegreen', 'paleturquoise', 'palevioletred',
        'papayawhip', 'peachpuff', 'peru', 'pink', 'plum', 'powderblue', 'purple', 'rebeccapurple',
        'red', 'rosybrown', 'royalblue', 'saddlebrown', 'salmon', 'sandybrown', 'seagreen',
        'seashell', 'sienna', 'silver', 'skyblue', 'slateblue', 'slategray', 'slategrey', 'snow',
        'springgreen', 'steelblue', 'tan', 'teal', 'thistle', 'tomato', 'turquoise', 'violet',
        'wheat', 'white', 'whitesmoke', 'yellow', 'yellowgreen',
    ];

    /**
     * @return list<array{file: string, line: int, match: string}>
     */
    public static function scan(string $file, string $contents): array
    {
        $source = self::withoutIgnoredSpans($contents);
        $found = [];

        foreach (self::patterns() as $pattern) {
            $found += self::matches($pattern, $source);
        }

        $found += self::declarationColors($source);

        ksort($found);

        $findings = [];

        foreach ($found as $offset => $match) {
            $findings[] = [
                'file' => $file,
                'line' => substr_count($source, "\n", 0, $offset) + 1,
                'match' => $match,
            ];
        }

        return $findings;
    }

    /**
     * Every pattern captures the offending text as the `color` group.
     *
     * @return list<string>
     */
    private static function patterns(): array
    {
        $hex = self::HEX;
        $prefixes = implode('|', self::UTILITY_PREFIXES);
        $palette = implode('|', self::PALETTE);
        $named = implode('|', self::NAMED_COLORS);
        $keys = self::COLOR_KEYS;
        $attributes = self::COLOR_ATTRIBUTES;

        return [
            // Hex as a value: right after `:`, `(`, `[`, `,` or an opening quote.
            "~(?<=[:(\\[,'\"])\\s*(?<color>{$hex})~",
            // Colour functions, also as Tailwind arbitrary values such as `[rgb(…)]`.
            '~(?<![\w.$-])(?<color>(?:rgba?|hsla?|oklch|oklab|color)\([^()]*\))~',
            // Tailwind palette utilities, with variants such as `hover:` or `!`.
            "~(?<=^|[\\s\"'`:!])(?<color>(?:{$prefixes})-(?:{$palette})(?:-\\d{2,3})?(?:/\\d{1,3})?)(?![\\w-])~m",
            // Named colour as a quoted style value in scripts: `{ color: 'red' }`, `el.style.color = 'red'`.
            "~(?<![\\w-])(?:{$keys})\\s*[:=]\\s*(['\"`])\\s*(?<color>{$named})\\s*\\1~i",
            // Named colour as a literal attribute value: `<path fill=\"white\">`; bindings such as `:fill` are skipped.
            "~(?<![\\w:.@-])(?:{$attributes})\\s*=\\s*(['\"])\\s*(?<color>{$named})\\s*\\1~i",
        ];
    }

    /**
     * Hex colours anywhere in a declaration value and named colours in colour properties.
     *
     * A value runs to `;`, `{`, `}`, a quote or a tag bracket, across line breaks.
     *
     * @return array<int, string> matches by offset
     */
    private static function declarationColors(string $source): array
    {
        $named = '~(?<![\w-])(?<color>'.implode('|', self::NAMED_COLORS).')(?![\w-])~i';
        $found = [];

        preg_match_all(
            '~(?<![\w-])(?<property>[a-z-]+)\s*:(?<value>[^;{}"\'<>]+)~i',
            $source,
            $declarations,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
        );

        foreach ($declarations as $declaration) {
            [$value, $offset] = $declaration['value'];

            $found += self::matches('~(?<color>'.self::HEX.')~', $value, $offset);

            if (preg_match(self::COLOR_PROPERTIES, $declaration['property'][0]) === 1) {
                $found += self::matches($named, $value, $offset);
            }
        }

        return $found;
    }

    /**
     * @return array<int, string> the `color` group of every match, by offset in the whole file
     */
    private static function matches(string $pattern, string $subject, int $baseOffset = 0): array
    {
        preg_match_all($pattern, $subject, $matches, PREG_OFFSET_CAPTURE);

        $found = [];

        foreach ($matches['color'] as [$match, $offset]) {
            if ($offset >= 0) {
                $found[$baseOffset + $offset] = $match;
            }
        }

        return $found;
    }

    /**
     * Blank out ignored spans, keeping offsets and line breaks.
     */
    private static function withoutIgnoredSpans(string $contents): string
    {
        foreach (self::IGNORED_SPANS as $pattern) {
            $contents = (string) preg_replace_callback(
                $pattern,
                fn (array $match): string => (string) preg_replace('/[^\n]/', ' ', $match[0]),
                $contents,
            );
        }

        return $contents;
    }
}
