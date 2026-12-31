<?php

namespace App\Http\Controllers;

use App\Support\CatalogQuery;
use App\Support\CategoryPresenter;
use App\Support\ProductPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Services\ReviewService;

class ProductController extends FrontendController
{
    public function __construct(
        protected CatalogQuery $catalog,
        protected ReviewService $reviews
    ) {}

    /**
     * All products with filters and sorting.
     */
    public function index(Request $request): View
    {
        return $this->renderCatalog($request, null);
    }

    /**
     * Legacy catalogue alias redirects to the canonical collection index.
     */
    public function legacyIndex(Request $request): RedirectResponse
    {
        return $this->canonicalRedirect($request, 'collections/all');
    }

    /**
     * A single product with gallery, variants and approved reviews.
     */
    public function show(string $slug, Request $request): View|RedirectResponse
    {
        $product = Product::query()
            ->published()
            ->with(['translations', 'variants', 'categories.translations'])
            ->whereHas('translations', fn (Builder $builder) => $builder->where('slug', $slug))
            ->firstOrFail();

        $activeTranslation = $product->translations->firstWhere('locale', app()->getLocale());

        if ($activeTranslation !== null && $activeTranslation->slug !== $slug) {
            return $this->canonicalRedirect($request, 'products/'.$activeTranslation->slug);
        }

        $reviews = $this->reviews->approvedFor($product);

        return $this->render('frontend.pages.product', [
            'product' => ProductPresenter::detail($product),
            'reviews' => $reviews->map(fn ($review) => [
                'id' => $review->getKey(),
                'rating' => (int) $review->rating,
                'title' => $review->title,
                'body' => $review->body,
                'author' => $review->user?->name ?? __('frontend.verified_customer'),
                'created_at' => $review->created_at?->toIso8601String(),
            ])->values()->all(),
            'reviewStatus' => session('review_status'),
            'heading' => ProductPresenter::card($product)['name'],
            'locale' => app()->getLocale(),
        ]);
    }

    public function submitReview(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->isPublished(), 404);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:180'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->reviews->submit(
                $product,
                auth()->id(),
                (int) $data['rating'],
                $data['title'] ?? null,
                $data['body'] ?? null,
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('review_status', __('frontend.review_pending'));
    }

    protected function renderCatalog(Request $request, ?string $categorySlug, ?array $category = null): View
    {
        $products = $this->catalog->paginate($request, $categorySlug, (int) config('frontend.per_page', 12));

        return $this->render('frontend.pages.catalog', [
            'heading' => $category['name'] ?? __('frontend.all_products'),
            'subheading' => $category['description'] ?? null,
            'category' => $category,
            'products' => $products->toArray(),
            'categories' => CategoryPresenter::all(),
            'brands' => $this->catalog->brands(),
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'category' => (string) ($categorySlug ?: $request->query('category', '')),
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
            'baseUrl' => home_url('collections/all', app()->getLocale()),
        ]);
    }
}
