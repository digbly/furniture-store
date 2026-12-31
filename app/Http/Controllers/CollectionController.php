<?php

namespace App\Http\Controllers;

use App\Support\CatalogQuery;
use App\Support\CategoryPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Product;

class CollectionController extends FrontendController
{
    public function __construct(protected CatalogQuery $catalog) {}

    /**
     * `/collections/all` lists every published product.
     */
    public function all(Request $request): View
    {
        return app(ProductController::class)->index($request);
    }

    /**
     * A product category with its products and filters.
     */
    public function show(string $slug, Request $request): View|RedirectResponse
    {
        $category = Category::query()
            ->with('translations')
            ->whereHas('translations', fn (Builder $builder) => $builder->where('slug', $slug))
            ->firstOrFail();

        $activeTranslation = $category->translations->firstWhere('locale', app()->getLocale());

        if ($activeTranslation !== null && $activeTranslation->slug !== $slug) {
            return $this->canonicalRedirect($request, 'collections/'.$activeTranslation->slug);
        }

        $card = CategoryPresenter::card($category);
        $products = $this->catalog->paginate($request, $slug, (int) config('frontend.per_page', 12));

        return $this->render('frontend.pages.catalog', [
            'heading' => $card['name'],
            'subheading' => $card['description'],
            'category' => $card,
            'products' => $products->toArray(),
            'categories' => CategoryPresenter::all(),
            'brands' => $this->catalog->brands(),
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'category' => $slug,
                'brand' => (string) $request->query('brand', ''),
                'min_price' => (string) $request->query('min_price', ''),
                'max_price' => (string) $request->query('max_price', ''),
                'sort' => (string) $request->query('sort', 'newest'),
                'sale' => (string) $request->query('sale', ''),
                'in_stock' => (string) $request->query('in_stock', ''),
            ],
            'sorts' => [
                'newest' => __('frontend.sort_newest'),
                'price_asc' => __('frontend.sort_price_asc'),
                'price_desc' => __('frontend.sort_price_desc'),
                'name' => __('frontend.sort_name'),
                'popular' => __('frontend.sort_popular'),
            ],
            'baseUrl' => $card['url'],
        ]);
    }

    /**
     * Quick add-to-cart helper used by product cards (variant id resolved in the
     * view when the product only has one purchasable variant).
     */
    public function product(string $slug): Product
    {
        return Product::query()
            ->published()
            ->with(['translations', 'variants'])
            ->whereHas('translations', fn (Builder $builder) => $builder->where('slug', $slug))
            ->firstOrFail();
    }
}
