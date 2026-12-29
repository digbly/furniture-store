<?php

namespace App\Support\MenuSources;

use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductTranslation;

/**
 * Menu builder source for products. Adds the public URL the menu item resolves.
 */
class ProductMenuSource extends Product
{
    protected $translationModel = ProductTranslation::class;

    public function getUrl(): ?string
    {
        $translation = $this->translate(app()->getLocale()) ?: $this->translations->first();

        if (! $translation?->slug) {
            return null;
        }

        return home_url('products/'.$translation->slug, app()->getLocale());
    }
}
