<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TaxRateRequest extends FormRequest
{
    /** Percent form input, up to two decimal places and at most 100. */
    public const RATE_PATTERN = '/^\d{1,3}(\.\d{1,2})?$/';

    protected function prepareForValidation(): void
    {
        $country = $this->input('country');
        $region = $this->input('region');

        $this->merge([
            'country' => filled($country) ? mb_strtoupper(trim((string) $country)) : null,
            'region' => filled($region) ? trim((string) $region) : null,
            'rate' => is_string($this->input('rate')) ? trim($this->input('rate')) : $this->input('rate'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('ecommerce.fields.name'),
            'country' => __('ecommerce.tax_rates.country'),
            'region' => __('ecommerce.tax_rates.region'),
            'rate' => __('ecommerce.tax_rates.rate'),
            'is_inclusive' => __('ecommerce.tax_rates.inclusive'),
            'priority' => __('ecommerce.fields.position'),
            'is_active' => __('ecommerce.fields.active'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
            'region' => ['nullable', 'string', 'max:100'],
            'rate' => ['required', 'regex:'.self::RATE_PATTERN],
            'is_inclusive' => ['boolean'],
            'priority' => ['nullable', 'integer', 'min:-1000', 'max:100000'],
            'is_active' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rate = $this->input('rate');

            if (is_string($rate) && preg_match(self::RATE_PATTERN, $rate) && self::toBasisPoints($rate) > 10000) {
                $validator->errors()->add('rate', __('ecommerce.tax_rates.rate_max'));
            }
        });
    }

    /**
     * Convert a percentage string (e.g. "10" or "8.25") to basis points.
     */
    public static function toBasisPoints(string|int|float $rate): int
    {
        $value = trim((string) $rate);
        [$units, $decimals] = array_pad(explode('.', $value, 2), 2, '');
        $decimals = str_pad($decimals, 2, '0');

        return (int) $units * 100 + (int) substr($decimals, 0, 2);
    }

    public static function toPercent(int $basisPoints): string
    {
        $units = intdiv($basisPoints, 100);
        $remainder = str_pad((string) ($basisPoints % 100), 2, '0', STR_PAD_LEFT);

        if ($remainder === '00') {
            return (string) $units;
        }

        return $units.'.'.rtrim($remainder, '0');
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'country' => $data['country'] ?? null,
            'region' => filled($data['region'] ?? null) ? $data['region'] : null,
            'rate_basis_points' => self::toBasisPoints($data['rate']),
            'is_inclusive' => $this->boolean('is_inclusive'),
            'priority' => (int) ($data['priority'] ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
