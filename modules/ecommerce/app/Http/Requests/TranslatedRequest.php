<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Shared handling of the per-language tabs: empty tabs are dropped and slugs
 * are unique within a language.
 */
abstract class TranslatedRequest extends FormRequest
{
    abstract protected function translationTable(): string;

    abstract protected function translationForeignKey(): string;

    abstract protected function model(): ?Model;

    protected function prepareForValidation(): void
    {
        $translations = collect((array) $this->input('translations'))
            ->filter(fn ($row) => is_array($row) && filled($row['name'] ?? null))
            ->map(function (array $row): array {
                if (blank($row['slug'] ?? null)) {
                    $row['slug'] = $this->freeSlug((string) $row['name'], (string) ($row['locale'] ?? ''));
                }

                return $row;
            })
            ->all();

        $this->merge(['translations' => $translations]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function translationRules(): array
    {
        return [
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', 'max:5', 'distinct'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.slug' => ['required', 'string', 'max:190', 'alpha_dash'],
            'translations.*.description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach ((array) $this->input('translations') as $index => $row) {
                if ($this->slugTaken((string) ($row['slug'] ?? ''), (string) ($row['locale'] ?? ''))) {
                    $validator->errors()->add("translations.$index.slug", __('ecommerce.errors.slug_taken'));
                }
            }
        });
    }

    protected function slugTaken(string $slug, string $locale): bool
    {
        return DB::table($this->translationTable())
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->when($this->model(), fn ($query, Model $model) => $query
                ->where($this->translationForeignKey(), '!=', $model->getKey()))
            ->exists();
    }

    protected function freeSlug(string $name, string $locale): string
    {
        $base = Str::limit(Str::slug($name) ?: Str::lower(Str::random(8)), 180, '');
        $slug = $base;

        for ($i = 2; $this->slugTaken($slug, $locale); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
