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
     * CSS properties whose value may hold a colour, where named colours are reported; also custom properties.
     */
    private const string COLOR_PROPERTIES = '/^(?:color|background(?:-color)?|border(?:-[a-z-]+)?|outline(?:-color)?|fill|stroke|box-shadow|text-shadow|caret-color|accent-color|text-decoration(?:-color)?|stop-color|flood-color|lighting-color|column-rule(?:-color)?|--[\w-]+)$/i';

    /**
     * SVG and HTML attributes whose literal value is a colour.
     */
    private const string COLOR_ATTRIBUTES = 'fill|stroke|stop-color|flood-color|lighting-color|color';

    /**
     * Script inside markup: `<script>` blocks and values of Vue bindings, events and directives.
     *
     * @var list<string>
     */
    private const array SCRIPT_REGIONS = [
        '~<script\b[^>]*>(?<script>.*?)</script>~s',
        '~(?<=\s)(?::|v-bind:|v-[\w-]+(?::[\w.\[\]-]+)?|@|#)[\w.\[\]-]*\s*=\s*"(?<script>[^"]*)"~',
    ];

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
        [$markup, $script] = self::split($file, $source);

        $found = self::markupColors($markup)
            + self::scriptColors($script)
            + self::matches(self::paletteUtility(), $source)
            + self::styleValueColors($source);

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
     * Markup (styles, templates) and script parts of a file, each the full length with the other part blanked.
     *
     * @return array{0: string, 1: string}
     */
    private static function split(string $file, string $source): array
    {
        $blank = (string) preg_replace('/[^\n]/', ' ', $source);

        if (preg_match('~\.(?:ts|js|mjs)$~', $file) === 1) {
            return [$blank, self::withoutLineComments($source)];
        }

        if (str_ends_with($file, '.css')) {
            return [$source, $blank];
        }

        $markup = $source;
        $script = $blank;

        foreach (self::SCRIPT_REGIONS as $pattern) {
            preg_match_all($pattern, $source, $regions, PREG_OFFSET_CAPTURE);

            foreach ($regions['script'] as [$region, $offset]) {
                if ($offset < 0) {
                    continue;
                }

                $markup = substr_replace($markup, (string) preg_replace('/[^\n]/', ' ', $region), $offset, strlen($region));
                $script = substr_replace($script, $region, $offset, strlen($region));
            }
        }

        return [$markup, self::withoutLineComments($script)];
    }

    /**
     * Colours in styles and templates: hex and colour function values, literal SVG attributes and declarations.
     *
     * @return array<int, string> matches by offset
     */
    private static function markupColors(string $markup): array
    {
        $hex = self::HEX;
        $named = implode('|', self::NAMED_COLORS);
        $attributes = self::COLOR_ATTRIBUTES;

        return self::matches("~(?<=[:(\\[,'\"])\\s*(?<color>{$hex})~", $markup)
            + self::matches(self::colorFunction(), $markup)
            + self::matches("~(?<![\\w:.@-])(?:{$attributes})\\s*=\\s*(['\"])\\s*(?<color>{$named})\\s*\\1~i", $markup)
            + self::declarationColors($markup);
    }

    /**
     * Hex and colour function values inside string literals of scripts; code such as `#add in value` is skipped.
     *
     * @return array<int, string> matches by offset
     */
    private static function scriptColors(string $script): array
    {
        $found = [];

        preg_match_all('~([\'"])(?<string>(?:(?!\1)[^\n\\\\]|\\\\.)*)\1|`(?<template>[^`]*)`~', $script, $strings, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($strings as $string) {
            [$value, $offset] = isset($string['template']) && $string['template'][1] >= 0 ? $string['template'] : $string['string'];

            $found += self::matches('~(?<![\w&])(?<color>'.self::HEX.')~', $value, $offset);
            $found += self::matches(self::colorFunction(), $value, $offset);
        }

        return $found;
    }

    /**
     * Named colours in quoted style values of scripts and bindings: `{ border: '1px solid red' }`,
     * `{ 'background-color': 'red' }`, `el.style.color = 'red'`, `style.setProperty('--x', 'red')`.
     *
     * A value counts only in a style position: an object value that ends with `,`, `}` or the line,
     * so that types such as `{ color: 'red' | 'blue' }` and plain assignments are skipped.
     *
     * @return array<int, string> matches by offset
     */
    private static function styleValueColors(string $source): array
    {
        $patterns = [
            '~(?<![\w.$#-])(?<kq>[\'"]?)(?<key>--[\w-]+|[A-Za-z][\w-]*)\k<kq>\s*:\s*(?<vq>[\'"`])(?<value>(?:(?!\k<vq>)[^\n])*)\k<vq>(?=\s*(?:[,;})\]]|$))~m',
            '~\bstyle\.(?<key>[A-Za-z]\w*)\s*=\s*(?<vq>[\'"`])(?<value>(?:(?!\k<vq>)[^\n])*)\k<vq>~',
            '~\bstyle\.setProperty\(\s*([\'"])(?<key>[\w-]+)\1\s*,\s*(?<vq>[\'"`])(?<value>(?:(?!\k<vq>)[^\n])*)\k<vq>~',
        ];

        $found = [];

        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

            foreach ($matches as $match) {
                if (self::isColorProperty($match['key'][0])) {
                    $found += self::matches(self::namedColor(), $match['value'][0], $match['value'][1]);
                }
            }
        }

        return $found;
    }

    /**
     * Whether a CSS property or a camelCase style key such as `caretColor` may hold a colour.
     */
    private static function isColorProperty(string $key): bool
    {
        $property = str_starts_with($key, '--') ? $key : strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $key));

        return preg_match(self::COLOR_PROPERTIES, $property) === 1;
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
        $found = [];

        preg_match_all(
            '~(?<![\w-])(?<property>-{0,2}[a-z][\w-]*)\s*:(?<value>[^;{}"\'<>]+)~i',
            $source,
            $declarations,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
        );

        foreach ($declarations as $declaration) {
            [$value, $offset] = $declaration['value'];

            $found += self::matches('~(?<color>'.self::HEX.')~', $value, $offset);

            if (self::isColorProperty($declaration['property'][0])) {
                $found += self::matches(self::namedColor(), $value, $offset);
            }
        }

        return $found;
    }

    /**
     * Tailwind palette utilities, with variants such as `hover:` or `!`.
     */
    private static function paletteUtility(): string
    {
        $prefixes = implode('|', self::UTILITY_PREFIXES);
        $palette = implode('|', self::PALETTE);

        return "~(?<=^|[\\s\"'`:!])(?<color>(?:{$prefixes})-(?:{$palette})(?:-\\d{2,3})?(?:/\\d{1,3})?)(?![\\w-])~m";
    }

    /**
     * Colour functions, also as Tailwind arbitrary values such as `[rgb(…)]`.
     */
    private static function colorFunction(): string
    {
        return '~(?<![\w.$-])(?<color>(?:rgba?|hsla?|oklch|oklab|color)\([^()]*\))~';
    }

    /**
     * A named colour as a whole word.
     */
    private static function namedColor(): string
    {
        return '~(?<![\w-])(?<color>'.implode('|', self::NAMED_COLORS).')(?![\w-])~i';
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
     * Blank out `// …` comments of scripts, keeping offsets; `://` in addresses is kept.
     */
    private static function withoutLineComments(string $script): string
    {
        return (string) preg_replace_callback(
            '~(?<![:/\w\'"`])//[^\n]*~',
            fn (array $match): string => str_repeat(' ', strlen($match[0])),
            $script,
        );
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
