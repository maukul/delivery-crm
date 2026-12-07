<?php

namespace Tests\Support\DesignSystem;

use RuntimeException;

/**
 * Minimal WOFF 1.0 reader: table directory, `cmap` (formats 4 and 12) and horizontal metrics.
 */
final class WoffFont
{
    private const string SIGNATURE = 'wOFF';

    private const int HEADER_LENGTH = 44;

    private const int DIRECTORY_ENTRY_LENGTH = 20;

    /**
     * @var array<string, string> decompressed tables by tag
     */
    private array $tables = [];

    private ?string $characterMap = null;

    private function __construct(private readonly string $bytes, private readonly string $name)
    {
        $this->readDirectory();
    }

    public static function fromFile(string $path): self
    {
        $bytes = @file_get_contents($path);

        if ($bytes === false) {
            throw new RuntimeException("Cannot read font [{$path}].");
        }

        return new self($bytes, basename($path));
    }

    public function headMagicNumber(): int
    {
        return $this->uint32($this->table('head'), 12);
    }

    public function glyphCount(): int
    {
        return $this->uint16($this->table('maxp'), 4);
    }

    public function hasGlyph(int $codepoint): bool
    {
        return $this->glyphIndex($codepoint) !== 0;
    }

    /**
     * Advance width of a single character in font units.
     */
    public function advanceWidth(string $character): int
    {
        $glyph = $this->glyphIndex(mb_ord($character));
        $metricsCount = $this->uint16($this->table('hhea'), 34);

        return $this->uint16($this->table('hmtx'), 4 * min($glyph, $metricsCount - 1));
    }

    public function glyphIndex(int $codepoint): int
    {
        $subtable = $this->characterMap();

        return match ($this->uint16($subtable, 0)) {
            4 => $this->glyphFromFormat4($subtable, $codepoint),
            12 => $this->glyphFromFormat12($subtable, $codepoint),
            default => throw new RuntimeException("{$this->name}: unsupported cmap format."),
        };
    }

    private function readDirectory(): void
    {
        if (substr($this->bytes, 0, 4) !== self::SIGNATURE) {
            throw new RuntimeException("{$this->name}: not a WOFF 1.0 file.");
        }

        $tableCount = $this->uint16($this->bytes, 12);

        for ($index = 0; $index < $tableCount; $index++) {
            $entry = self::HEADER_LENGTH + $index * self::DIRECTORY_ENTRY_LENGTH;
            $tag = substr($this->bytes, $entry, 4);
            $offset = $this->uint32($this->bytes, $entry + 4);
            $compressedLength = $this->uint32($this->bytes, $entry + 8);
            $originalLength = $this->uint32($this->bytes, $entry + 12);
            $data = substr($this->bytes, $offset, $compressedLength);

            if ($compressedLength < $originalLength) {
                $data = gzuncompress($data);

                if ($data === false) {
                    throw new RuntimeException("{$this->name}: cannot decompress table [{$tag}].");
                }
            }

            $this->tables[$tag] = $data;
        }
    }

    private function table(string $tag): string
    {
        return $this->tables[$tag] ?? throw new RuntimeException("{$this->name}: no [{$tag}] table.");
    }

    /**
     * The Windows Unicode subtable: full repertoire (3,10) if present, otherwise BMP (3,1).
     */
    private function characterMap(): string
    {
        if ($this->characterMap !== null) {
            return $this->characterMap;
        }

        $cmap = $this->table('cmap');
        $offsets = [];

        for ($index = 0, $count = $this->uint16($cmap, 2); $index < $count; $index++) {
            $record = 4 + $index * 8;
            $key = $this->uint16($cmap, $record).','.$this->uint16($cmap, $record + 2);
            $offsets[$key] = $this->uint32($cmap, $record + 4);
        }

        $offset = $offsets['3,10'] ?? $offsets['3,1']
            ?? throw new RuntimeException("{$this->name}: no Windows Unicode cmap subtable.");

        return $this->characterMap = substr($cmap, $offset);
    }

    private function glyphFromFormat4(string $subtable, int $codepoint): int
    {
        if ($codepoint > 0xFFFF) {
            return 0;
        }

        $segmentCount = $this->uint16($subtable, 6) / 2;
        $endCodes = 14;
        $startCodes = $endCodes + 2 * $segmentCount + 2;
        $deltas = $startCodes + 2 * $segmentCount;
        $rangeOffsets = $deltas + 2 * $segmentCount;

        for ($segment = 0; $segment < $segmentCount; $segment++) {
            if ($this->uint16($subtable, $endCodes + 2 * $segment) < $codepoint) {
                continue;
            }

            $start = $this->uint16($subtable, $startCodes + 2 * $segment);

            if ($start > $codepoint) {
                return 0;
            }

            $delta = $this->uint16($subtable, $deltas + 2 * $segment);
            $rangeOffsetPosition = $rangeOffsets + 2 * $segment;
            $rangeOffset = $this->uint16($subtable, $rangeOffsetPosition);

            if ($rangeOffset === 0) {
                return ($codepoint + $delta) & 0xFFFF;
            }

            $glyph = $this->uint16($subtable, $rangeOffsetPosition + $rangeOffset + 2 * ($codepoint - $start));

            return $glyph === 0 ? 0 : ($glyph + $delta) & 0xFFFF;
        }

        return 0;
    }

    private function glyphFromFormat12(string $subtable, int $codepoint): int
    {
        for ($index = 0, $count = $this->uint32($subtable, 12); $index < $count; $index++) {
            $group = 16 + $index * 12;
            $start = $this->uint32($subtable, $group);

            if ($codepoint >= $start && $codepoint <= $this->uint32($subtable, $group + 4)) {
                return $this->uint32($subtable, $group + 8) + ($codepoint - $start);
            }
        }

        return 0;
    }

    private function uint16(string $data, int $offset): int
    {
        return unpack('n', $data, $offset)[1];
    }

    private function uint32(string $data, int $offset): int
    {
        return unpack('N', $data, $offset)[1];
    }
}
