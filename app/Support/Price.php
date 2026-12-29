<?php

namespace App\Support;

use InvalidArgumentException;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

/**
 * Formats the integer minor units stored by the ecommerce module for display.
 * Currency metadata and decimal rules come from the module's Currency helper.
 */
class Price
{
    public static function currency(): string
    {
        return Currency::base();
    }

    public static function format(?int $minor, ?string $currency = null): string
    {
        return Money::format($minor ?? 0, $currency ?? self::currency());
    }

    /**
     * Convert a whole currency amount typed in a filter form to minor units.
     */
    public static function fromInput(mixed $amount): ?int
    {
        if ($amount === null || $amount === '' || ! is_numeric($amount)) {
            return null;
        }

        $currency = self::currency();
        $decimals = Currency::decimals($currency);
        $normalized = number_format((float) $amount, $decimals, '.', '');

        try {
            $minor = Money::toCents($normalized, $currency);
        } catch (InvalidArgumentException) {
            return null;
        }

        return max(0, $minor);
    }
}
