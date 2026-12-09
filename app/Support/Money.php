<?php

namespace App\Support;

final class Money
{
    /** Format an integer amount of piastres as an Egyptian pound string. */
    public static function format(int $piastres, bool $withCurrency = true): string
    {
        $sign = $piastres < 0 ? '-' : '';
        $absolute = abs($piastres);
        $pounds = intdiv($absolute, 100);
        $cents = $absolute % 100;

        $formatted = $sign.number_format($pounds).'.'.str_pad((string) $cents, 2, '0', STR_PAD_LEFT);

        return $withCurrency ? $formatted.' EGP' : $formatted;
    }

    /** Render piastres as a plain decimal string without thousands separators. */
    public static function toDecimal(int $piastres): string
    {
        $sign = $piastres < 0 ? '-' : '';
        $absolute = abs($piastres);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Parse a decimal string such as "1,250.75" into piastres. */
    public static function parse(string $value): int
    {
        $clean = str_replace([',', ' ', 'EGP', 'egp'], '', trim($value));

        if ($clean === '' || ! preg_match('/^-?\d+(\.\d{1,2})?$/', $clean)) {
            throw new \InvalidArgumentException("Cannot read the amount [{$value}] as money.");
        }

        $negative = str_starts_with($clean, '-');
        $clean = ltrim($clean, '-');
        [$pounds, $cents] = array_pad(explode('.', $clean), 2, '0');
        $cents = str_pad($cents, 2, '0');

        $piastres = ((int) $pounds) * 100 + (int) $cents;

        return $negative ? -$piastres : $piastres;
    }

    /** Basis points applied to an amount, rounded to the nearest piastre. */
    public static function bps(int $amountPiastres, int $basisPoints): int
    {
        return (int) round($amountPiastres * $basisPoints / 10000);
    }
}
