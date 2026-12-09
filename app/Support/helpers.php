<?php

use App\Support\Money;

if (! function_exists('money')) {
    /** Format piastres for display, e.g. "1,250.75 EGP". */
    function money(int $piastres): string
    {
        return Money::format($piastres);
    }
}

if (! function_exists('money_plain')) {
    /** Format piastres without the currency suffix. */
    function money_plain(int $piastres): string
    {
        return Money::format($piastres, false);
    }
}
