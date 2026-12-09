<?php

namespace Tests\Support\DesignSystem;

use RuntimeException;

/**
 * Reads the design system stylesheet and compares its custom properties with the token export.
 */
final class ThemeCss
{
    private const string THEME = '@theme';

    private const string ROOT = ':root';

    private const string DARK = ':root[data-theme="dark"]';

    private const string SYSTEM_DARK_MEDIA = '@media (prefers-color-scheme: dark)';

    private const string SYSTEM_DARK = ':root:not([data-theme="light"])';

    /**
     * @param  list<array{selector: string, declarations: array<string, string>, children: list<mixed>}>  $blocks
     */
    private function __construct(private readonly array $blocks) {}

    public static function fromFile(string $path): self
    {
        $css = @file_get_contents($path);

        if ($css === false) {
            throw new RuntimeException("Cannot read stylesheet [{$path}].");
        }

        return self::fromString($css);
    }

    public static function fromString(string $css): self
    {
        return new self(self::parse((string) preg_replace('~/\*.*?\*/~s', '', $css)));
    }

    /**
     * Variables of the light theme: `@theme` plus the plain `:root` block.
     *
     * @return array<string, string>
     */
    public function lightVariables(): array
    {
        $variables = [];

        foreach ($this->blocks as $block) {
            if ($this->label($block['selector']) === self::THEME || $block['selector'] === self::ROOT) {
                $variables = [...$variables, ...$this->variables($block['declarations'])];
            }
        }

        return $variables;
    }

    /**
     * Variables of the dark theme chosen explicitly with `data-theme="dark"`.
     *
     * @return array<string, string>
     */
    public function darkVariables(): array
    {
        return $this->variablesOf($this->blocks, self::DARK);
    }

    /**
     * Variables of the dark theme taken from the system preference.
     *
     * @return array<string, string>
     */
    public function systemDarkVariables(): array
    {
        foreach ($this->blocks as $block) {
            if ($block['selector'] === self::SYSTEM_DARK_MEDIA) {
                return $this->variablesOf($block['children'], self::SYSTEM_DARK);
            }
        }

        return [];
    }

    /**
     * Declarations of every rule with the given selector, at any depth (e.g. inside `@layer`).
     *
     * @return array<string, string>
     */
    public function ruleDeclarations(string $selector): array
    {
        $declarations = [];

        foreach ($this->allBlocks($this->blocks) as $block) {
            if ($block['selector'] === $selector) {
                $declarations = [...$declarations, ...$block['declarations']];
            }
        }

        return $declarations;
    }

    /**
     * Selectors of blocks that give `--color-*` a value other than `initial`.
     *
     * @return list<string>
     */
    public function blocksDefiningColors(): array
    {
        $selectors = [];

        foreach ($this->allBlocks($this->blocks) as $block) {
            $colors = array_filter(
                $this->variables($block['declarations']),
                fn (string $name): bool => str_starts_with($name, '--color-'),
                ARRAY_FILTER_USE_KEY,
            );

            if ($colors !== []) {
                $selectors[] = $this->label($block['selector']);
            }
        }

        return $selectors;
    }

    /**
     * Differences between the stylesheet and the export, in both directions.
     *
     * @return list<string> lines like `color.primary (dark): css #… ≠ export #…`
     */
    public function mismatches(DesignTokens $tokens): array
    {
        [$light, $dark] = $this->expectedVariables($tokens);

        return [
            ...$this->compare('light', $this->withoutBreakpoints($this->lightVariables()), $light),
            ...$this->compare('dark', $this->darkVariables(), $dark),
            ...$this->compare('system dark', $this->systemDarkVariables(), $dark),
        ];
    }

    /**
     * Expected variables per theme, keyed by variable name with the token path alongside.
     *
     * @return array{array<string, array{token: string, value: string}>, array<string, array{token: string, value: string}>}
     */
    private function expectedVariables(DesignTokens $tokens): array
    {
        $data = $tokens->toArray();
        $light = [];
        $dark = [];

        $themed = function (string $variable, string $token, array $themes) use (&$light, &$dark): void {
            $light[$variable] = ['token' => $token, 'value' => (string) ($themes['light'] ?? '')];
            $dark[$variable] = ['token' => $token, 'value' => (string) ($themes['dark'] ?? '')];
        };

        $plain = function (string $variable, string $token, mixed $value) use (&$light): void {
            $light[$variable] = [
                'token' => $token,
                'value' => is_array($value) ? (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : (string) $value,
            ];
        };

        foreach ($data['color'] ?? [] as $name => $themes) {
            $themed("--color-{$name}", "color.{$name}", $themes);
        }

        foreach ($data['statusTone'] ?? [] as $tone => $parts) {
            foreach ($parts as $part => $themes) {
                $themed("--color-status-tone-{$tone}-{$part}", "statusTone.{$tone}.{$part}", $themes);
            }
        }

        foreach ($data['shadow'] ?? [] as $name => $value) {
            $plain("--shadow-{$name}", "shadow.{$name}", $value);
        }

        foreach ($data['font'] ?? [] as $name => $value) {
            $plain("--font-{$name}", "font.{$name}", $value);
        }

        foreach ($data['text'] ?? [] as $name => $level) {
            $plain("--text-{$name}", "text.{$name}.size", $level['size'] ?? '');
            $plain("--text-{$name}--line-height", "text.{$name}.lineHeight", $level['lineHeight'] ?? '');
            $plain("--text-{$name}--font-weight", "text.{$name}.weight", $level['weight'] ?? '');
        }

        $groups = ['space' => 'spacing', 'radius' => 'radius', 'border' => 'border', 'layout' => 'layout'];

        foreach ($groups as $group => $prefix) {
            foreach ($data[$group] ?? [] as $name => $value) {
                $plain("--{$prefix}-{$name}", "{$group}.{$name}", $value);
            }
        }

        foreach (['width', 'offset'] as $name) {
            if (isset($data['focus'][$name])) {
                $plain("--focus-{$name}", "focus.{$name}", $data['focus'][$name]);
            }
        }

        return [$light, $dark];
    }

    /**
     * @param  array<string, string>  $actual
     * @param  array<string, array{token: string, value: string}>  $expected
     * @return list<string>
     */
    private function compare(string $theme, array $actual, array $expected): array
    {
        $lines = [];

        foreach ($expected as $variable => ['token' => $token, 'value' => $value]) {
            if (! array_key_exists($variable, $actual)) {
                $lines[] = "{$token} ({$theme}): no css variable {$variable}";
            } elseif ($this->normalize($actual[$variable]) !== $this->normalize($value)) {
                $lines[] = "{$token} ({$theme}): css {$actual[$variable]} ≠ export {$value}";
            }
        }

        foreach (array_diff_key($actual, $expected) as $variable => $value) {
            $lines[] = "{$variable} ({$theme}): no token for css value {$value}";
        }

        return $lines;
    }

    /**
     * @param  array<string, string>  $variables
     * @return array<string, string>
     */
    private function withoutBreakpoints(array $variables): array
    {
        return array_filter(
            $variables,
            fn (string $name): bool => ! str_starts_with($name, '--breakpoint-'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function normalize(string $value): string
    {
        return strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
    }

    /**
     * At-rules are named by their keyword (`@theme static` → `@theme`).
     */
    private function label(string $selector): string
    {
        return str_starts_with($selector, '@') ? strtok($selector, ' ') : $selector;
    }

    /**
     * @param  list<array{selector: string, declarations: array<string, string>, children: list<mixed>}>  $blocks
     * @return array<string, string>
     */
    private function variablesOf(array $blocks, string $selector): array
    {
        $variables = [];

        foreach ($blocks as $block) {
            if ($block['selector'] === $selector) {
                $variables = [...$variables, ...$this->variables($block['declarations'])];
            }
        }

        return $variables;
    }

    /**
     * Custom properties with a value; resets such as `--color-*: initial` are left out.
     *
     * @param  array<string, string>  $declarations
     * @return array<string, string>
     */
    private function variables(array $declarations): array
    {
        return array_filter(
            $declarations,
            fn (string $value, string $name): bool => str_starts_with($name, '--')
                && ! str_contains($name, '*')
                && $this->normalize($value) !== 'initial',
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * @param  list<array{selector: string, declarations: array<string, string>, children: list<mixed>}>  $blocks
     * @return list<array{selector: string, declarations: array<string, string>, children: list<mixed>}>
     */
    private function allBlocks(array $blocks): array
    {
        $all = [];

        foreach ($blocks as $block) {
            $all[] = $block;
            array_push($all, ...$this->allBlocks($block['children']));
        }

        return $all;
    }

    /**
     * Split CSS into blocks: selector or at-rule prelude, own declarations and nested blocks.
     *
     * @return list<array{selector: string, declarations: array<string, string>, children: list<mixed>}>
     */
    private static function parse(string $css): array
    {
        $blocks = [];
        $prelude = '';
        $length = strlen($css);

        for ($position = 0; $position < $length; $position++) {
            $character = $css[$position];

            if ($character === ';') {
                $prelude = '';

                continue;
            }

            if ($character !== '{') {
                $prelude .= $character;

                continue;
            }

            $depth = 1;
            $start = $position + 1;

            while ($depth > 0 && ++$position < $length) {
                $depth += match ($css[$position]) {
                    '{' => 1,
                    '}' => -1,
                    default => 0,
                };
            }

            $body = substr($css, $start, $position - $start);

            $blocks[] = [
                'selector' => trim((string) preg_replace('/\s+/', ' ', $prelude)),
                'declarations' => self::declarations($body),
                'children' => str_contains($body, '{') ? self::parse($body) : [],
            ];

            $prelude = '';
        }

        return $blocks;
    }

    /**
     * Declarations directly inside a block body, nested blocks excluded.
     *
     * @return array<string, string>
     */
    private static function declarations(string $body): array
    {
        $ownText = '';
        $depth = 0;

        foreach (str_split($body) as $character) {
            if ($character === '{') {
                $depth++;
                $ownText = (string) preg_replace('/[^;]*$/', '', $ownText);
            } elseif ($character === '}') {
                $depth--;
            } elseif ($depth === 0) {
                $ownText .= $character;
            }
        }

        $declarations = [];

        foreach (explode(';', $ownText) as $statement) {
            if (! str_contains($statement, ':')) {
                continue;
            }

            [$property, $value] = explode(':', $statement, 2);
            $declarations[trim($property)] = trim($value);
        }

        return $declarations;
    }
}
