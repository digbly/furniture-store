<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class ShippingZoneRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'countries' => $this->asString($this->input('countries')),
            'regions' => $this->asString($this->input('regions')),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('ecommerce.fields.name'),
            'countries' => __('ecommerce.shipping.countries'),
            'regions' => __('ecommerce.shipping.regions'),
            'position' => __('ecommerce.fields.position'),
            'is_active' => __('ecommerce.fields.active'),
            'rates.*.name' => __('ecommerce.fields.name'),
            'rates.*.type' => __('ecommerce.fields.type'),
            'rates.*.price' => __('ecommerce.fields.price'),
            'rates.*.min_subtotal' => __('ecommerce.fields.min_subtotal'),
            'rates.*.max_subtotal' => __('ecommerce.shipping.max_subtotal'),
            'rates.*.position' => __('ecommerce.fields.position'),
            'rates.*.is_active' => __('ecommerce.fields.active'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $money = 'regex:'.Money::pattern(Currency::base());

        return [
            'name' => ['required', 'string', 'max:255'],
            'countries' => ['nullable', 'string', 'max:500'],
            'regions' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
            'rates' => ['nullable', 'array'],
            'rates.*.id' => ['nullable', 'uuid'],
            'rates.*.name' => ['required', 'string', 'max:255'],
            'rates.*.type' => ['required', Rule::in([
                ShippingRate::TYPE_FLAT,
                ShippingRate::TYPE_FREE,
                ShippingRate::TYPE_PER_ITEM,
            ])],
            'rates.*.price' => ['nullable', 'string', $money],
            'rates.*.min_subtotal' => ['nullable', 'string', $money],
            'rates.*.max_subtotal' => ['nullable', 'string', $money],
            'rates.*.position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'rates.*.is_active' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (['countries' => [true, 2], 'regions' => [false, 100]] as $field => [$uppercase, $max]) {
                foreach ($this->parseList($this->input($field), $uppercase) ?? [] as $index => $item) {
                    if (mb_strlen($item) > $max) {
                        $validator->errors()->add($field, __('ecommerce.shipping.'.($field === 'countries' ? 'countries' : 'regions')));

                        break;
                    }
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function zoneAttributes(): array
    {
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'countries' => $this->parseList($data['countries'] ?? null, true),
            'regions' => $this->parseList($data['regions'] ?? null, false),
            'position' => (int) ($data['position'] ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    protected function asString(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = implode(',', $value);
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * Rates converted to their persisted representation (integer cents).
     *
     * @return list<array<string, mixed>>
     */
    public function rateAttributes(): array
    {
        $data = $this->validated();
        $currency = Currency::base();

        return collect($data['rates'] ?? [])
            ->map(function (array $rate) use ($currency): array {
                $cents = fn ($value): ?int => filled($value) ? Money::toCents((string) $value, $currency) : null;

                return [
                    'id' => $rate['id'] ?? null,
                    'name' => $rate['name'],
                    'type' => $rate['type'],
                    'price' => $cents($rate['price'] ?? null) ?? 0,
                    'min_subtotal' => $cents($rate['min_subtotal'] ?? null),
                    'max_subtotal' => $cents($rate['max_subtotal'] ?? null),
                    'position' => (int) ($rate['position'] ?? 0),
                    'is_active' => (bool) ($rate['is_active'] ?? false),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<string>|null
     */
    protected function parseList(mixed $value, bool $uppercase): ?array
    {
        if (is_array($value)) {
            $parts = $value;
        } elseif (is_string($value)) {
            $parts = explode(',', $value);
        } else {
            return null;
        }

        $items = collect($parts)
            ->map(fn ($item): string => trim((string) $item))
            ->filter(fn (string $item): bool => $item !== '')
            ->map(fn (string $item): string => $uppercase ? mb_strtoupper($item) : $item)
            ->unique()
            ->values()
            ->all();

        return $items === [] ? null : $items;
    }
}
