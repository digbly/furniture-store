<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class CouponRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => __('ecommerce.fields.code'),
            'type' => __('ecommerce.fields.type'),
            'value' => __('ecommerce.fields.value'),
            'min_subtotal' => __('ecommerce.fields.min_subtotal'),
            'max_discount' => __('ecommerce.fields.max_discount'),
            'usage_limit' => __('ecommerce.fields.usage_limit'),
            'per_user_limit' => __('ecommerce.fields.per_user_limit'),
            'starts_at' => __('ecommerce.fields.starts_at'),
            'expires_at' => __('ecommerce.fields.expires_at'),
            'free_shipping' => __('ecommerce.coupons.free_shipping'),
            'auto_apply' => __('ecommerce.coupons.auto_apply'),
            'stackable' => __('ecommerce.coupons.stackable'),
            'products' => __('ecommerce.coupons.products'),
            'categories' => __('ecommerce.coupons.categories'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $currency = Currency::base();
        $money = 'regex:'.Money::pattern($currency);
        $percent = $this->input('type') === Coupon::TYPE_PERCENT;

        return [
            'code' => ['required', 'alpha_dash', 'max:50',
                Rule::unique('ecommerce_coupons', 'code')->ignore($this->route('coupon'))],
            'type' => ['required', Rule::in([Coupon::TYPE_PERCENT, Coupon::TYPE_FIXED])],
            'value' => $percent ? ['required', 'integer', 'between:1,100'] : ['required', $money, 'not_regex:/^0+(\.0+)?$/'],
            'min_subtotal' => ['nullable', $money],
            'max_discount' => ['nullable', $money, 'not_regex:/^0+(\.0+)?$/'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', ...($this->filled('starts_at') ? ['after:starts_at'] : [])],
            'is_active' => ['boolean'],
            'free_shipping' => ['boolean'],
            'auto_apply' => ['boolean'],
            'stackable' => ['boolean'],
            'products' => ['nullable', 'array'],
            'products.*' => ['uuid', 'exists:ecommerce_products,id'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['uuid', 'exists:ecommerce_categories,id'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(): array
    {
        $data = $this->validated();
        $currency = Currency::base();
        $cents = fn (?string $value): ?int => filled($value) ? Money::toCents($value, $currency) : null;

        return [
            'code' => $data['code'],
            'type' => $data['type'],
            'value' => $data['type'] === Coupon::TYPE_PERCENT ? (int) $data['value'] : Money::toCents($data['value'], $currency),
            'min_subtotal' => $cents($data['min_subtotal'] ?? null) ?? 0,
            'max_discount' => $cents($data['max_discount'] ?? null),
            'usage_limit' => $data['usage_limit'] ?? null,
            'per_user_limit' => $data['per_user_limit'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => $this->boolean('is_active'),
            'free_shipping' => $this->boolean('free_shipping'),
            'auto_apply' => $this->boolean('auto_apply'),
            'stackable' => $this->boolean('stackable'),
        ];
    }

    /**
     * @return list<string>
     */
    public function productIds(): array
    {
        return array_values($this->validated('products', []));
    }

    /**
     * @return list<string>
     */
    public function categoryIds(): array
    {
        return array_values($this->validated('categories', []));
    }
}
