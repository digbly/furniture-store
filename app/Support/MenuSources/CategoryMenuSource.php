<?php

namespace App\Support\MenuSources;

use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\CategoryTranslation;

/**
 * Menu builder source for product categories. Adds the public URL.
 */
class CategoryMenuSource extends Category
{
    protected $translationModel = CategoryTranslation::class;

    public function getUrl(): ?string
    {
        $translation = $this->translate(app()->getLocale()) ?: $this->translations->first();

        if (! $translation?->slug) {
            return null;
        }

        return home_url('collections/'.$translation->slug, app()->getLocale());
    }
}
