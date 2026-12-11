<?php

namespace App\Support;

class Money
{
    /**
     * Formats an amount in Algerian dinars the way customers read it: "12 500 DA".
     */
    public static function format(int|float|string|null $amount): string
    {
        $amount = (float) $amount;
        $decimals = floor($amount) === $amount ? 0 : 2;

        return number_format($amount, $decimals, ',', ' ').' DA';
    }
}
