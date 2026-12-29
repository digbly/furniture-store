<?php

namespace Modules\Ecommerce\Support;

use Digbly\Core\Facades\Setting;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Multi-currency metadata, configuration and minor-unit conversion helpers.
 */
class Currency
{
    public static function base(): string
    {
        $code = Setting::get('ecommerce_base_currency', config('ecommerce.currency', 'USD'));
        $code = strtoupper(trim((string) ($code ?? '')));

        if ($code === '' || ! self::isSupported($code)) {
            return 'USD';
        }

        return $code;
    }

    /**
     * @return array<string, array{name: string, symbol: string, decimals: int}>
     */
    public static function supported(): array
    {
        return (array) config('ecommerce.currencies', []);
    }

    public static function isSupported(string $code): bool
    {
        $code = strtoupper(trim($code));

        return $code !== '' && array_key_exists($code, self::supported());
    }

    public static function normalize(?string $code): ?string
    {
        if ($code === null) {
            return null;
        }

        $code = strtoupper(trim($code));

        if ($code === '' || ! array_key_exists($code, self::supported())) {
            return null;
        }

        return $code;
    }

    public static function decimals(?string $code = null): int
    {
        if ($code === null || trim($code) === '') {
            $code = self::base();
        } else {
            $code = strtoupper(trim($code));
        }

        $metadata = self::supported()[$code] ?? null;

        if (! is_array($metadata) || ! array_key_exists('decimals', $metadata)) {
            return 2;
        }

        return (int) $metadata['decimals'];
    }

    public static function symbol(?string $code = null): string
    {
        if ($code === null || trim($code) === '') {
            $code = self::base();
        } else {
            $code = strtoupper(trim($code));
        }

        $symbols = (array) config('ecommerce.currency_symbols', []);

        if (array_key_exists($code, $symbols) && filled($symbols[$code])) {
            return (string) $symbols[$code];
        }

        $metadata = self::supported()[$code] ?? null;

        if (is_array($metadata) && isset($metadata['symbol']) && $metadata['symbol'] !== '') {
            return (string) $metadata['symbol'];
        }

        return $code.' ';
    }

    public static function name(string $code): string
    {
        $code = strtoupper(trim($code));
        $metadata = self::supported()[$code] ?? null;

        if (is_array($metadata) && isset($metadata['name']) && $metadata['name'] !== '') {
            return (string) $metadata['name'];
        }

        return $code;
    }

    /**
     * The configured rate is expressed as 1 base unit = X units of the target currency.
     */
    public static function rate(string $code): ?string
    {
        $code = strtoupper(trim($code));

        if ($code === '') {
            return null;
        }

        if ($code === self::base()) {
            return '1';
        }

        if (! self::isSupported($code)) {
            return null;
        }

        try {
            $rate = DB::table('ecommerce_currencies')->where('code', $code)->value('rate');
        } catch (Throwable) {
            return null;
        }

        if ($rate === null) {
            return null;
        }

        $rate = trim((string) $rate);

        return self::isPositiveDecimal($rate) ? $rate : null;
    }

    public static function isActive(string $code): bool
    {
        $code = strtoupper(trim($code));

        if ($code === '' || ! self::isSupported($code)) {
            return false;
        }

        if ($code === self::base()) {
            return true;
        }

        try {
            $active = DB::table('ecommerce_currencies')->where('code', $code)->value('is_active');
        } catch (Throwable) {
            return false;
        }

        if ($active === null) {
            return false;
        }

        return filter_var($active, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return list<string>
     */
    public static function active(): array
    {
        $base = self::base();
        $codes = [$base];

        foreach (array_keys(self::supported()) as $code) {
            $code = strtoupper((string) $code);

            if ($code === $base) {
                continue;
            }

            if (self::isActive($code)) {
                $codes[] = $code;
            }
        }

        return array_values(array_unique($codes));
    }

    /**
     * Active currencies other than the base, in supported order.
     *
     * @return list<string>
     */
    public static function activeNonBase(): array
    {
        $base = self::base();

        return array_values(array_filter(
            self::active(),
            fn (string $code): bool => $code !== $base
        ));
    }

    /**
     * Admin-entered rates are limited to decimal(20, 8) and must be positive.
     */
    public static function isValidRate(string $rate): bool
    {
        $rate = trim($rate);

        if (! preg_match('/^\d{1,12}(\.\d{1,8})?$/', $rate)) {
            return false;
        }

        return preg_match('/[1-9]/', $rate) === 1;
    }

    public static function assertActive(string $code): string
    {
        $code = self::normalize($code);

        if ($code === null) {
            throw CommerceException::make('currency_unavailable');
        }

        if ($code === self::base()) {
            return $code;
        }

        if (self::activeRate($code) === null) {
            throw CommerceException::make('currency_unavailable');
        }

        return $code;
    }

    /**
     * The rate of an active non-base currency, fetched in one row read.
     */
    private static function activeRate(string $code): ?string
    {
        try {
            $row = DB::table('ecommerce_currencies')
                ->where('code', $code)
                ->first(['rate', 'is_active']);
        } catch (Throwable) {
            return null;
        }

        if (! $row || ! filter_var($row->is_active, FILTER_VALIDATE_BOOLEAN) || $row->rate === null) {
            return null;
        }

        $rate = trim((string) $row->rate);

        return self::isPositiveDecimal($rate) ? $rate : null;
    }

    public static function convertFromBase(int $baseMinor, string $to): int
    {
        $base = self::base();
        $target = self::normalize($to);

        if ($target === null) {
            throw CommerceException::make('currency_unavailable');
        }

        if ($target === $base) {
            return $baseMinor;
        }

        $rate = self::activeRate($target);

        if ($rate === null) {
            throw CommerceException::make('currency_unavailable');
        }

        return self::convertFromBaseWithRate($baseMinor, $target, $rate);
    }

    /**
     * Convert using an explicit rate snapshot, without consulting the active currency table.
     */
    public static function convertFromBaseWithRate(int $baseMinor, string $to, string $rate): int
    {
        $base = self::base();
        $target = strtoupper(trim($to));

        if ($target === $base) {
            return $baseMinor;
        }

        if (! self::isSupported($target) || ! self::isPositiveDecimal($rate)) {
            throw CommerceException::make('currency_unavailable');
        }

        [$rateInt, $scale] = self::parseRate($rate);

        if ($rateInt === '0') {
            throw CommerceException::make('currency_unavailable');
        }

        // result = amount * (rateInt / 10^scale) * 10^(targetDecimals - baseDecimals)
        $exponent = self::decimals($target) - self::decimals($base) - $scale;
        $absolute = (string) ($baseMinor < 0 ? -$baseMinor : $baseMinor);

        if ($absolute === '0') {
            return 0;
        }

        if ($exponent >= 0) {
            $numerator = self::appendZeros(self::multiply($absolute, $rateInt), $exponent);
            $denominator = '1';
        } else {
            $numerator = self::multiply($absolute, $rateInt);
            $denominator = '1'.str_repeat('0', -$exponent);
        }

        $rounded = self::divideHalfUp($numerator, $denominator);

        return self::signedInt($rounded, $baseMinor < 0);
    }

    public static function convertToBase(int $amountMinor, string $from): int
    {
        $base = self::base();
        $source = self::normalize($from);

        if ($source === null) {
            throw CommerceException::make('currency_unavailable');
        }

        if ($source === $base) {
            return $amountMinor;
        }

        $rate = self::activeRate($source);

        if ($rate === null) {
            throw CommerceException::make('currency_unavailable');
        }

        return self::convertToBaseWithRate($amountMinor, $source, $rate);
    }

    /**
     * Convert using an explicit rate snapshot, without consulting the active currency table.
     */
    public static function convertToBaseWithRate(int $amountMinor, string $from, string $rate): int
    {
        $base = self::base();
        $source = strtoupper(trim($from));

        if ($source === $base) {
            return $amountMinor;
        }

        if (! self::isSupported($source) || ! self::isPositiveDecimal($rate)) {
            throw CommerceException::make('currency_unavailable');
        }

        [$rateInt, $scale] = self::parseRate($rate);

        if ($rateInt === '0') {
            throw CommerceException::make('currency_unavailable');
        }

        // result = amount * 10^(scale + baseDecimals - sourceDecimals) / rateInt
        $exponent = $scale + self::decimals($base) - self::decimals($source);
        $absolute = (string) ($amountMinor < 0 ? -$amountMinor : $amountMinor);

        if ($absolute === '0') {
            return 0;
        }

        if ($exponent >= 0) {
            $numerator = self::appendZeros($absolute, $exponent);
            $denominator = $rateInt;
        } else {
            $numerator = $absolute;
            $denominator = self::appendZeros($rateInt, -$exponent);
        }

        $rounded = self::divideHalfUp($numerator, $denominator);

        return self::signedInt($rounded, $amountMinor < 0);
    }

    public static function convert(int $amountMinor, string $from, string $to): int
    {
        $base = self::base();
        $fromCode = self::normalize($from);
        $toCode = self::normalize($to);

        if ($fromCode === null || $toCode === null) {
            throw CommerceException::make('currency_unavailable');
        }

        if ($fromCode === $toCode) {
            self::assertActive($fromCode);

            return $amountMinor;
        }

        if ($fromCode === $base) {
            $baseAmount = $amountMinor;
        } else {
            $fromRate = self::activeRate($fromCode);

            if ($fromRate === null) {
                throw CommerceException::make('currency_unavailable');
            }

            $baseAmount = self::convertToBaseWithRate($amountMinor, $fromCode, $fromRate);
        }

        if ($toCode === $base) {
            return $baseAmount;
        }

        $toRate = self::activeRate($toCode);

        if ($toRate === null) {
            throw CommerceException::make('currency_unavailable');
        }

        return self::convertFromBaseWithRate($baseAmount, $toCode, $toRate);
    }

    private static function isPositiveDecimal(string $value): bool
    {
        $value = trim($value);

        if ($value === '' || $value[0] === '-') {
            return false;
        }

        if ($value[0] === '+') {
            $value = substr($value, 1);
        }

        if (! preg_match('/^\d+(?:\.\d+)?$|^\.\d+$/', $value)) {
            return false;
        }

        return preg_match('/[1-9]/', $value) === 1;
    }

    /**
     * @return array{0: string, 1: int} integer digits and decimal scale
     */
    private static function parseRate(string $rate): array
    {
        $rate = trim($rate);

        if ($rate !== '' && $rate[0] === '+') {
            $rate = substr($rate, 1);
        }

        if (! preg_match('/^\d+(?:\.\d+)?$|^\.\d+$/', $rate)) {
            return ['0', 0];
        }

        if (str_contains($rate, '.')) {
            [$integer, $fraction] = explode('.', $rate, 2);
        } else {
            $integer = $rate;
            $fraction = '';
        }

        $integer = ltrim($integer, '0');
        $fraction = rtrim($fraction, '0');
        $digits = ltrim($integer.$fraction, '0');

        return [$digits === '' ? '0' : $digits, strlen($fraction)];
    }

    private static function appendZeros(string $value, int $count): string
    {
        if ($count <= 0 || $value === '0') {
            return $value;
        }

        return $value.str_repeat('0', $count);
    }

    private static function multiply(string $a, string $b): string
    {
        $a = ltrim($a, '0');
        $b = ltrim($b, '0');

        if ($a === '' || $b === '') {
            return '0';
        }

        $lenA = strlen($a);
        $lenB = strlen($b);
        $result = array_fill(0, $lenA + $lenB, 0);

        for ($i = $lenA - 1; $i >= 0; $i--) {
            $digitA = (int) $a[$i];

            for ($j = $lenB - 1; $j >= 0; $j--) {
                $sum = $digitA * (int) $b[$j] + $result[$i + $j + 1];
                $result[$i + $j + 1] = $sum % 10;
                $result[$i + $j] += intdiv($sum, 10);
            }
        }

        $out = ltrim(implode('', $result), '0');

        return $out === '' ? '0' : $out;
    }

    private static function divideHalfUp(string $numerator, string $denominator): string
    {
        $denominator = ltrim($denominator, '0');

        if ($denominator === '') {
            throw CommerceException::make('currency_unavailable');
        }

        $numerator = ltrim($numerator, '0');

        if ($numerator === '') {
            return '0';
        }

        $quotient = '';
        $remainder = '0';
        $length = strlen($numerator);

        for ($i = 0; $i < $length; $i++) {
            $remainder = ltrim($remainder.$numerator[$i], '0');

            if ($remainder === '') {
                $remainder = '0';
            }

            $digit = 0;

            while (self::compareIntegers($remainder, $denominator) >= 0) {
                $remainder = self::subtractIntegers($remainder, $denominator);
                $digit++;
            }

            $quotient .= (string) $digit;
        }

        $quotient = ltrim($quotient, '0');

        if ($quotient === '') {
            $quotient = '0';
        }

        if ($remainder !== '0' && self::compareIntegers(self::multiply($remainder, '2'), $denominator) >= 0) {
            $quotient = self::incrementInteger($quotient);
        }

        return $quotient;
    }

    private static function compareIntegers(string $a, string $b): int
    {
        $a = ltrim($a, '0') ?: '0';
        $b = ltrim($b, '0') ?: '0';

        if (strlen($a) !== strlen($b)) {
            return strlen($a) <=> strlen($b);
        }

        return strcmp($a, $b);
    }

    private static function subtractIntegers(string $a, string $b): string
    {
        $a = ltrim($a, '0');
        $b = ltrim($b, '0');
        $lenA = strlen($a);
        $lenB = strlen($b);
        $result = '';
        $borrow = 0;

        for ($i = 0; $i < $lenA; $i++) {
            $digit = (int) $a[$lenA - 1 - $i] - $borrow;
            $sub = $i < $lenB ? (int) $b[$lenB - 1 - $i] : 0;

            if ($digit < $sub) {
                $digit += 10;
                $borrow = 1;
            } else {
                $borrow = 0;
            }

            $result = (string) ($digit - $sub).$result;
        }

        $result = ltrim($result, '0');

        return $result === '' ? '0' : $result;
    }

    private static function incrementInteger(string $value): string
    {
        $result = '';
        $carry = 1;

        for ($i = strlen($value) - 1; $i >= 0; $i--) {
            $sum = (int) $value[$i] + $carry;
            $result = (string) ($sum % 10).$result;
            $carry = intdiv($sum, 10);
        }

        if ($carry > 0) {
            $result = (string) $carry.$result;
        }

        return ltrim($result, '0') ?: '0';
    }

    private static function signedInt(string $magnitude, bool $negative): int
    {
        if ($magnitude === '0') {
            return 0;
        }

        return (int) ($negative ? '-'.$magnitude : $magnitude);
    }
}
