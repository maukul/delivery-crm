<?php

namespace Tests\Support\DesignSystem;

use InvalidArgumentException;
use JsonException;

/**
 * Read access to the design token export (`resources/css/design-system/tokens.json`).
 */
final class DesignTokens
{
    private const string COLOR_FORMAT = '/^#[0-9a-f]{6}([0-9a-f]{2})?$/i';

    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(private readonly array $data) {}

    /**
     * @throws JsonException
     */
    public static function load(?string $path = null): self
    {
        $path ??= resource_path('css/design-system/tokens.json');

        return self::fromArray(json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @return list<string>
     */
    public function colorNames(): array
    {
        return array_keys($this->data['color'] ?? []);
    }

    /**
     * @return list<string>
     */
    public function statusToneNames(): array
    {
        return array_keys($this->data['statusTone'] ?? []);
    }

    public function color(string $name, string $theme): string
    {
        return $this->data['color'][$name][$theme]
            ?? throw new InvalidArgumentException("Unknown colour token [color.{$name}] ({$theme}).");
    }

    public function statusTone(string $tone, string $part, string $theme): string
    {
        return $this->data['statusTone'][$tone][$part][$theme]
            ?? throw new InvalidArgumentException("Unknown status tone token [statusTone.{$tone}.{$part}] ({$theme}).");
    }

    /**
     * @return list<array{fg: string, bg: string, min: float}>
     */
    public function contrastPairs(): array
    {
        return array_map(
            fn (array $pair): array => ['fg' => $pair['fg'], 'bg' => $pair['bg'], 'min' => (float) $pair['min']],
            array_values($this->data['contrastPairs'] ?? []),
        );
    }

    /**
     * Resolve a reference such as `color.text` or `statusTone.red.bg` to a colour value.
     *
     * @throws InvalidArgumentException when the reference points nowhere
     */
    public function resolve(string $reference, string $theme): string
    {
        $parts = explode('.', $reference);

        $value = match (true) {
            count($parts) === 2 && $parts[0] === 'color' => $this->data['color'][$parts[1]][$theme] ?? null,
            count($parts) === 3 && $parts[0] === 'statusTone' && in_array($parts[2], ['bg', 'fg'], true) => $this->data['statusTone'][$parts[1]][$parts[2]][$theme] ?? null,
            default => null,
        };

        return is_string($value)
            ? $value
            : throw new InvalidArgumentException("Unknown token reference [{$reference}] ({$theme}).");
    }

    /**
     * Roles from the given list that have no colour token.
     *
     * @param  list<string>  $roles
     * @return list<string>
     */
    public function missingRoles(array $roles): array
    {
        return array_values(array_diff($roles, $this->colorNames()));
    }

    /**
     * Colour tokens with a missing theme or a value that is not `#rrggbb` / `#rrggbbaa`.
     *
     * @return list<string> entries like `primary (dark)` or `statusTone.red.bg (light)`
     */
    public function invalidColors(): array
    {
        $values = [];

        foreach ($this->data['color'] ?? [] as $name => $themes) {
            $values[$name] = $themes;
        }

        foreach ($this->data['statusTone'] ?? [] as $tone => $parts) {
            foreach ($parts as $part => $themes) {
                $values["statusTone.{$tone}.{$part}"] = $themes;
            }
        }

        $invalid = [];

        foreach ($values as $name => $themes) {
            foreach (['light', 'dark'] as $theme) {
                $value = $themes[$theme] ?? null;

                if (! is_string($value) || preg_match(self::COLOR_FORMAT, $value) !== 1) {
                    $invalid[] = "{$name} ({$theme})";
                }
            }
        }

        return $invalid;
    }

    /**
     * Shadows that do not take every colour from a colour token, so they would not switch with the theme.
     *
     * A shadow is lengths, `inset` and `var(--color-…)` references; anything else is a colour of its own.
     *
     * @return list<string> lines like `shadow.2: #1a2027`
     */
    public function invalidShadows(): array
    {
        $invalid = [];

        foreach ($this->data['shadow'] ?? [] as $name => $value) {
            if (! is_string($value)) {
                $invalid[] = "shadow.{$name}: one value for both themes expected";

                continue;
            }

            $references = [];
            $fallbacks = [];

            $rest = (string) preg_replace_callback(
                '/var\(\s*--color-([\w-]+)\s*(?:,(?<fallback>[^()]*(?:\([^()]*\)[^()]*)*))?\)/',
                function (array $match) use (&$references, &$fallbacks): string {
                    $references[] = $match[1];

                    if (trim($match['fallback'] ?? '') !== '') {
                        $fallbacks[] = 'fallback '.trim($match['fallback'])." in var(--color-{$match[1]})";
                    }

                    return ' ';
                },
                $value,
            );

            preg_match_all('/[\w-]+\([^()]*\)|[^\s,()]+/', $rest, $words);

            $literals = array_filter(
                $words[0],
                fn (string $word): bool => preg_match('/^(?:-?(?:\d+|\d*\.\d+)(?:px|rem|em)?|inset)$/i', $word) !== 1,
            );

            foreach ([...$fallbacks, ...$literals] as $problem) {
                $invalid[] = "shadow.{$name}: {$problem}";
            }

            if ($references === []) {
                $invalid[] = "shadow.{$name}: no colour token";
            }

            foreach ($references as $color) {
                if (! array_key_exists($color, $this->data['color'] ?? [])) {
                    $invalid[] = "shadow.{$name}: unknown colour token {$color}";
                }
            }
        }

        return $invalid;
    }
}
