<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Ecommerce\Console\CancelExpiredOrders;
use Modules\Ecommerce\Support\Currency;

class SettingsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $requestedBase = $this->input('ecommerce_base_currency');
        $requestedBase = is_string($requestedBase) ? strtoupper(trim($requestedBase)) : null;
        $baseChanging = $requestedBase !== null
            && $requestedBase !== ''
            && Currency::isSupported($requestedBase)
            && $requestedBase !== Currency::base();

        $rules = [
            'ecommerce_unpaid_expiry_hours' => ['required', 'integer', 'min:'.CancelExpiredOrders::MIN_HOURS, 'max:720'],
            'ecommerce_offline_expiry_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
            'ecommerce_base_currency' => ['nullable', 'string', Rule::in(array_keys(Currency::supported()))],
        ];

        if (! $baseChanging) {
            $rules['currencies'] = ['nullable', 'array'];
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('ecommerce_base_currency') && is_string($this->input('ecommerce_base_currency'))) {
            $this->merge([
                'ecommerce_base_currency' => strtoupper(trim($this->input('ecommerce_base_currency'))),
            ]);
        }

        $currencies = $this->input('currencies');

        if (is_array($currencies)) {
            $normalized = [];

            foreach ($currencies as $key => $row) {
                $normalized[strtoupper(trim((string) $key))] = $row;
            }

            $this->merge(['currencies' => $normalized]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $requestedBase = $this->input('ecommerce_base_currency');
            $hasBaseInput = is_string($requestedBase) && $requestedBase !== '';
            $requestedBase = $hasBaseInput ? strtoupper(trim($requestedBase)) : null;
            $currentBase = Currency::base();
            $base = $requestedBase !== null && Currency::isSupported($requestedBase)
                ? $requestedBase
                : $currentBase;
            $baseChanging = $requestedBase !== null && Currency::isSupported($requestedBase) && $requestedBase !== $currentBase;

            if ($baseChanging && $this->baseCurrencyLocked()) {
                $validator->errors()->add('ecommerce_base_currency', __('ecommerce.settings.base_currency_locked'));
            }

            // Submitted rates were expressed against the old base, so they are
            // discarded when the base currency changes instead of being validated.
            if ($baseChanging || ! $this->exists('currencies')) {
                return;
            }

            $currencies = $this->input('currencies');

            if (! is_array($currencies)) {
                $validator->errors()->add('currencies', __('ecommerce.errors.currency_invalid'));

                return;
            }

            foreach (array_keys($currencies) as $rawCode) {
                $code = strtoupper(trim((string) $rawCode));

                if (! Currency::isSupported($code)) {
                    $validator->errors()->add('currencies', __('ecommerce.errors.currency_invalid'));
                    $validator->errors()->add("currencies.{$rawCode}", __('ecommerce.errors.currency_invalid'));
                }
            }

            foreach (array_keys(Currency::supported()) as $code) {
                $code = strtoupper((string) $code);

                if ($code === $base) {
                    continue;
                }

                $row = $currencies[$code] ?? [];
                $row = is_array($row) ? $row : [];
                $active = filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $rate = $row['rate'] ?? null;
                $rate = is_scalar($rate) ? trim((string) $rate) : '';

                if ($active) {
                    if ($rate === '' || ! Currency::isValidRate($rate)) {
                        $validator->errors()->add(
                            "currencies.{$code}.rate",
                            __('ecommerce.settings.currency_rate_required', ['currency' => $code.' — '.Currency::name($code)])
                        );
                    }
                } elseif ($rate !== '' && ! Currency::isValidRate($rate)) {
                    $validator->errors()->add(
                        "currencies.{$code}.rate",
                        __('ecommerce.settings.currency_rate_required', ['currency' => $code.' — '.Currency::name($code)])
                    );
                }
            }
        });
    }

    private function baseCurrencyLocked(): bool
    {
        foreach (['ecommerce_products', 'ecommerce_coupons', 'ecommerce_shipping_rates', 'ecommerce_orders'] as $table) {
            if (DB::table($table)->exists()) {
                return true;
            }
        }

        return false;
    }
}
