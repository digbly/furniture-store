<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Validator;
use Modules\Ecommerce\Models\Category;

class CategoryRequest extends TranslatedRequest
{
    protected function translationTable(): string
    {
        return 'ecommerce_category_translations';
    }

    protected function translationForeignKey(): string
    {
        return 'category_id';
    }

    protected function model(): ?Model
    {
        return $this->route('category');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'translations' => __('ecommerce.fields.name'),
            'translations.*.name' => __('ecommerce.fields.name'),
            'translations.*.slug' => __('ecommerce.fields.slug'),
            'translations.*.description' => __('ecommerce.fields.description'),
            'parent_id' => __('ecommerce.fields.parent'),
            'position' => __('ecommerce.fields.position'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->translationRules() + [
            'parent_id' => ['nullable', 'uuid', 'exists:ecommerce_categories,id'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            $category = $this->model();
            $parentId = $this->input('parent_id');
            $seen = [];

            // Walking up from the new parent must never reach this category.
            while ($category && $parentId && ! isset($seen[$parentId])) {
                if ($parentId === $category->getKey()) {
                    $validator->errors()->add('parent_id', __('ecommerce.errors.category_cycle'));

                    return;
                }

                $seen[$parentId] = true;
                $parentId = Category::query()->whereKey($parentId)->value('parent_id');
            }
        });
    }
}
