<?php

namespace Tests\Support\Ui;

/**
 * Finds Tailwind padding, margin, gap and offset utilities outside the design system spacing scale.
 *
 * Sizes (`w-*`, `h-*`, `size-*`, `min-*`, `max-*`) come from the layout tokens and are not checked.
 */
final class SpacingScanner
{
    /**
     * Spacing utilities, longest first so that `gap-x` wins over `gap`.
     *
     * @var list<string>
     */
    private const array PREFIXES = [
        'scroll-mx', 'scroll-my', 'scroll-mt', 'scroll-mr', 'scroll-mb', 'scroll-ml', 'scroll-ms', 'scroll-me', 'scroll-m',
        'scroll-px', 'scroll-py', 'scroll-pt', 'scroll-pr', 'scroll-pb', 'scroll-pl', 'scroll-ps', 'scroll-pe', 'scroll-p',
        'space-x', 'space-y', 'gap-x', 'gap-y', 'gap', 'inset-x', 'inset-y', 'inset',
        'px', 'py', 'pt', 'pr', 'pb', 'pl', 'ps', 'pe', 'p',
        'mx', 'my', 'mt', 'mr', 'mb', 'ml', 'ms', 'me', 'm',
        'top', 'right', 'bottom', 'left', 'start', 'end',
    ];

    /**
     * Values allowed besides the scale: zero and one pixel.
     *
     * @var list<string>
     */
    private const array ALWAYS_ALLOWED = ['0', 'px'];

    /**
     * @param  list<string>  $scale  steps of the spacing scale, such as `1`, `1-half` or `half`
     * @return list<array{file: string, line: int, match: string}>
     */
    public static function scan(string $file, string $contents, array $scale): array
    {
        $prefixes = implode('|', self::PREFIXES);
        $pattern = '~(?<=^|[\s"\'`{},(:!])(?<utility>-?(?:'.$prefixes.')-(?<value>\d+(?:\.\d+)?|[a-z][a-z0-9-]*|\d+-[a-z]+|\[[^\]\s]*\]|\((?:[^()\s]|\([^()\s]*\))*\)))(?![\w/.\[(-])~m';

        preg_match_all($pattern, $contents, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $findings = [];

        foreach ($matches as $match) {
            if (self::isOutsideScale($match['value'][0], $scale)) {
                [$utility, $offset] = $match['utility'];

                $findings[] = [
                    'file' => $file,
                    'line' => substr_count($contents, "\n", 0, $offset) + 1,
                    'match' => $utility,
                ];
            }
        }

        return $findings;
    }

    /**
     * Numbers must be scale steps, arbitrary values are only allowed as token variables `(--…)`.
     * Keywords such as `auto` or `full` are not spacing and pass.
     *
     * @param  list<string>  $scale
     */
    private static function isOutsideScale(string $value, array $scale): bool
    {
        if (in_array($value, self::ALWAYS_ALLOWED, true) || in_array($value, $scale, true)) {
            return false;
        }

        if (str_starts_with($value, '[')) {
            return true;
        }

        if (str_starts_with($value, '(')) {
            return ! str_starts_with($value, '(--');
        }

        return preg_match('/^\d/', $value) === 1;
    }
}
