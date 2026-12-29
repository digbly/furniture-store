<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Payments\PaymentManager;

class PaymentMethodRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            // Keys are kept so an error lands on the language tab it came from.
            'translations' => array_filter(
                (array) $this->input('translations'),
                fn ($row) => is_array($row) && filled($row['name'] ?? null)
            ),
        ]);
    }

    /** The type is fixed once the method exists. */
    public function driver(): string
    {
        return (string) ($this->route('method')?->driver ?? $this->input('driver'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'driver' => __('ecommerce.fields.driver'),
            'position' => __('ecommerce.fields.position'),
            'translations' => __('ecommerce.fields.name'),
            'translations.*.name' => __('ecommerce.fields.name'),
            'translations.*.instructions' => __('ecommerce.payment_methods.instructions'),
        ];
    }

    /**
     * Credentials are optional: a gateway may only issue them after it has been
     * given the webhook URL of the saved method.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'translations' => ['required', 'array'],
            'translations.*.locale' => ['required', 'string', 'max:5', 'distinct'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.instructions' => ['nullable', 'string', 'max:2000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
            'config' => ['nullable', 'array'],
        ];

        if (! $this->route('method')) {
            $rules['driver'] = ['required', Rule::in(array_keys(app(PaymentManager::class)->all()))];
        }

        foreach ($this->fields() as $name => $field) {
            $rules["config.$name"] = ['nullable', 'string', 'max:500',
                ...(isset($field['options']) ? [Rule::in($field['options'])] : [])];
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    public function attributesForModel(?PaymentMethod $method = null): array
    {
        $config = [];

        foreach ($this->fields() as $name => $field) {
            $value = trim((string) $this->input("config.$name"));

            // A blank secret means "unchanged": the form never receives it.
            if ($value === '' && ! empty($field['secret'])) {
                $value = (string) $method?->setting($name);
            }

            if ($value !== '') {
                $config[$name] = $value;
            }
        }

        return [
            'driver' => $this->driver(),
            'config' => $config,
            'is_active' => $this->boolean('is_active'),
            'position' => (int) $this->input('position'),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function fields(): array
    {
        $gateway = app(PaymentManager::class)->all()[$this->driver()] ?? null;

        return $gateway?->fields() ?? [];
    }
}
