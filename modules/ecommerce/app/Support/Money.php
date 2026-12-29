<?php

namespace Modules\Ecommerce\Support;

use InvalidArgumentException;

/**
 * Amounts are stored as integer minor units so arithmetic never rounds through floats.
 */
class Money
{
    public const PATTERN = '/^\d{1,9}(\.\d{1,2})?$/';

    public static function pattern(?string $currency = null): string
    {
        $decimals = Currency::decimals($currency);

        if ($decimals === 2) {
            return self::PATTERN;
        }

        if ($decimals <= 0) {
            return '/^\d{1,9}$/';
        }

        return '/^\d{1,9}(\.\d{1,'.$decimals.'})?$/';
    }

    /**
     * Parse a major-unit amount into minor units for the given currency.
     */
    public static function toCents(string|int $amount, ?string $currency = null): int
    {
        $amount = trim((string) $amount);
        $decimals = Currency::decimals($currency);

        if (! preg_match(self::pattern($currency), $amount)) {
            throw new InvalidArgumentException("Invalid money amount [{$amount}].");
        }

        if ($decimals <= 0) {
            return (int) $amount;
        }

        [$units, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $fraction = str_pad($fraction, $decimals, '0');

        return (int) $units * (10 ** $decimals) + (int) $fraction;
    }

    public static function toMinor(string|int $amount, ?string $currency = null): int
    {
        return self::toCents($amount, $currency);
    }

    public static function toDecimal(?int $cents, ?string $currency = null): string
    {
        if ($cents === null) {
            return '';
        }

        $decimals = Currency::decimals($currency);
        $negative = $cents < 0;
        $absolute = $negative ? -$cents : $cents;

        if ($decimals <= 0) {
            return ($negative ? '-' : '').(string) $absolute;
        }

        $factor = 10 ** $decimals;

        return ($negative ? '-' : '')
            .intdiv($absolute, $factor)
            .'.'
            .str_pad((string) ($absolute % $factor), $decimals, '0', STR_PAD_LEFT);
    }

    /**
     * Format minor units for display using the currency symbol and decimals.
     */
    public static function format(int $cents, ?string $currency = null): string
    {
        $symbol = self::symbol($currency);
        $decimals = Currency::decimals($currency);
        $negative = $cents < 0;
        $absolute = $negative ? -$cents : $cents;

        if ($decimals <= 0) {
            $formatted = number_format($absolute);
        } else {
            $factor = 10 ** $decimals;
            $formatted = number_format(intdiv($absolute, $factor))
                .'.'.str_pad((string) ($absolute % $factor), $decimals, '0', STR_PAD_LEFT);
        }

        return ($negative ? '-' : '').$symbol.$formatted;
    }

    public static function symbol(?string $currency = null): string
    {
        return Currency::symbol($currency);
    }
}
