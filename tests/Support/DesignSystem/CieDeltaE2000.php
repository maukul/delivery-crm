<?php

namespace Tests\Support\DesignSystem;

/**
 * Colour difference CIEDE2000 between sRGB colours (D65 white point).
 */
final class CieDeltaE2000
{
    /**
     * Difference between two opaque `#rrggbb` colours.
     */
    public static function between(string $a, string $b): float
    {
        return self::betweenLab(self::toLab($a), self::toLab($b));
    }

    /**
     * Difference between two CIELAB colours.
     *
     * Follows Sharma, Wu and Dalal (2005), "The CIEDE2000 color-difference formula".
     *
     * @param  array{float, float, float}  $first
     * @param  array{float, float, float}  $second
     */
    public static function betweenLab(array $first, array $second): float
    {
        [$l1, $a1, $b1] = $first;
        [$l2, $a2, $b2] = $second;

        $chromaMean = (hypot($a1, $b1) + hypot($a2, $b2)) / 2;
        $g = 0.5 * (1 - sqrt($chromaMean ** 7 / ($chromaMean ** 7 + 25 ** 7)));

        $a1Prime = (1 + $g) * $a1;
        $a2Prime = (1 + $g) * $a2;
        $c1Prime = hypot($a1Prime, $b1);
        $c2Prime = hypot($a2Prime, $b2);
        $h1Prime = self::hueAngle($b1, $a1Prime);
        $h2Prime = self::hueAngle($b2, $a2Prime);

        $deltaL = $l2 - $l1;
        $deltaC = $c2Prime - $c1Prime;

        $hueDifference = $h2Prime - $h1Prime;
        if ($c1Prime * $c2Prime == 0.0) {
            $hueDifference = 0.0;
        } elseif ($hueDifference > 180) {
            $hueDifference -= 360;
        } elseif ($hueDifference < -180) {
            $hueDifference += 360;
        }
        $deltaH = 2 * sqrt($c1Prime * $c2Prime) * sin(deg2rad($hueDifference / 2));

        $lMean = ($l1 + $l2) / 2;
        $cMean = ($c1Prime + $c2Prime) / 2;

        if ($c1Prime * $c2Prime == 0.0) {
            $hMean = $h1Prime + $h2Prime;
        } elseif (abs($h1Prime - $h2Prime) <= 180) {
            $hMean = ($h1Prime + $h2Prime) / 2;
        } elseif ($h1Prime + $h2Prime < 360) {
            $hMean = ($h1Prime + $h2Prime + 360) / 2;
        } else {
            $hMean = ($h1Prime + $h2Prime - 360) / 2;
        }

        $t = 1
            - 0.17 * cos(deg2rad($hMean - 30))
            + 0.24 * cos(deg2rad(2 * $hMean))
            + 0.32 * cos(deg2rad(3 * $hMean + 6))
            - 0.20 * cos(deg2rad(4 * $hMean - 63));

        $deltaTheta = 30 * exp(-((($hMean - 275) / 25) ** 2));
        $rotationC = 2 * sqrt($cMean ** 7 / ($cMean ** 7 + 25 ** 7));
        $weightL = 1 + (0.015 * ($lMean - 50) ** 2) / sqrt(20 + ($lMean - 50) ** 2);
        $weightC = 1 + 0.045 * $cMean;
        $weightH = 1 + 0.015 * $cMean * $t;
        $rotationT = -sin(deg2rad(2 * $deltaTheta)) * $rotationC;

        return sqrt(
            ($deltaL / $weightL) ** 2
            + ($deltaC / $weightC) ** 2
            + ($deltaH / $weightH) ** 2
            + $rotationT * ($deltaC / $weightC) * ($deltaH / $weightH)
        );
    }

    /**
     * Convert an opaque `#rrggbb` colour to CIELAB through XYZ (D65).
     *
     * @return array{float, float, float}
     */
    public static function toLab(string $color): array
    {
        [$red, $green, $blue] = array_map(
            function (int $channel): float {
                $value = $channel / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            Wcag::channels($color),
        );

        $x = (0.4124564 * $red + 0.3575761 * $green + 0.1804375 * $blue) / 0.95047;
        $y = (0.2126729 * $red + 0.7151522 * $green + 0.0721750 * $blue) / 1.0;
        $z = (0.0193339 * $red + 0.1191920 * $green + 0.9503041 * $blue) / 1.08883;

        [$fx, $fy, $fz] = array_map(
            fn (float $value): float => $value > 216 / 24389
                ? $value ** (1 / 3)
                : (24389 / 27 * $value + 16) / 116,
            [$x, $y, $z],
        );

        return [116 * $fy - 16, 500 * ($fx - $fy), 200 * ($fy - $fz)];
    }

    private static function hueAngle(float $b, float $aPrime): float
    {
        if ($b == 0.0 && $aPrime == 0.0) {
            return 0.0;
        }

        $angle = rad2deg(atan2($b, $aPrime));

        return $angle < 0 ? $angle + 360 : $angle;
    }
}
