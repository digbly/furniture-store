<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'lines' => array_values(array_filter(
                (array) $this->input('lines'),
                fn ($line) => is_array($line) && filled($line['variant_id'] ?? null)
            )),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'user_id' => __('ecommerce.fields.customer'),
            'lines' => __('ecommerce.fields.items'),
            'lines.*.quantity' => __('ecommerce.fields.quantity'),
            'customer_name' => __('ecommerce.fields.name'),
            'customer_email' => __('ecommerce.fields.email'),
            'customer_phone' => __('ecommerce.fields.phone'),
            'customer_address' => __('ecommerce.fields.address'),
            'coupon_code' => __('ecommerce.fields.coupon'),
            'payment_method_id' => __('ecommerce.fields.payment_method'),
            'note' => __('ecommerce.fields.note'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'uuid', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.variant_id' => ['required', 'uuid'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'payment_method_id' => ['required', 'uuid'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Repeated rows of the same variant are one line.
     *
     * @return array<string, int>
     */
    public function lines(): array
    {
        $lines = [];

        foreach ($this->validated('lines') as $line) {
            $lines[$line['variant_id']] = ($lines[$line['variant_id']] ?? 0) + (int) $line['quantity'];
        }

        return $lines;
    }
}
