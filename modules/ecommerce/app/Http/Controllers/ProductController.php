<?php

namespace Modules\Ecommerce\Http\Controllers;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Admin\Support\MediaPreviewResolver;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Ecommerce\Actions\SaveProduct;
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Http\Requests\ProductRequest;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductPriceHistory;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class ProductController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(
        protected SaveProduct $saveProduct,
        protected MediaPreviewResolver $previews
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        return view('ecommerce::products.index', [
            'title' => __('ecommerce.products.title'),
            'search' => $search,
            'products' => Product::query()
                ->with(['translations', 'variants'])
                ->when($search !== '', fn ($query) => $query->whereHas(
                    'translations',
                    fn ($query) => $query->where('name', 'like', "%{$search}%")
                ))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'abilities' => [
                'create' => $this->allows($request, Permission::ProductsCreate->value),
                'update' => $this->allows($request, Permission::ProductsUpdate->value),
                'delete' => $this->allows($request, Permission::ProductsDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product(['status' => Product::STATUS_DRAFT]));
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load(['translations', 'variants.prices', 'categories', 'tags']));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->saveProduct->handle(new Product, $request->validated());

        return redirect()
            ->route('admin.ecommerce.products.edit', $product)
            ->with('success', __('ecommerce.notices.created'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->saveProduct->handle($product, $request->validated());

        return redirect()
            ->route('admin.ecommerce.products.edit', $product)
            ->with('success', __('ecommerce.notices.updated'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        // Order items keep their own copy of the name, SKU and price.
        $product->delete();

        return back()->with('success', __('ecommerce.notices.deleted'));
    }

    protected function form(Product $product): View
    {
        $images = (array) old('images', $product->images ?? []);
        $previews = $this->previews->byId($images);

        return view('ecommerce::products.form', [
            'title' => __('ecommerce.products.'.($product->exists ? 'edit' : 'create')),
            'product' => $product,
            'categories' => Category::query()->with('translations')->orderBy('position')->get(),
            'locales' => Language::formLocales(),
            'baseCurrency' => Currency::base(),
            'currencies' => $this->activeNonBaseCurrencies(),
            'images' => collect($images)
                ->map(fn ($id) => ['id' => $id, 'preview' => $previews[$id] ?? null])
                ->values()
                ->all(),
            'matrix' => $this->matrix($product),
            'tags' => session()->hasOldInput()
                ? (string) old('tags', '')
                : ($product->exists ? $product->tags->pluck('name')->join(', ') : ''),
            'allProducts' => Product::query()
                ->with('translations')
                ->when($product->exists, fn ($query) => $query->whereKeyNot($product->getKey()))
                ->orderByDesc('created_at')
                ->limit(200)
                ->get(),
            'relatedIds' => session()->hasOldInput()
                ? array_map('strval', (array) old('related_ids', []))
                : ($product->exists ? $product->relatedProducts()->pluck('ecommerce_products.id')->all() : []),
            'upsellIds' => session()->hasOldInput()
                ? array_map('strval', (array) old('upsell_ids', []))
                : ($product->exists ? $product->upsells()->pluck('ecommerce_products.id')->all() : []),
            'priceHistory' => $product->exists
                ? ProductPriceHistory::query()
                    ->with('variant')
                    ->whereIn('variant_id', $product->variants->pluck('id'))
                    ->latest()
                    ->limit(50)
                    ->get()
                : collect(),
        ]);
    }

    /**
     * @return array{options: array<int, mixed>, variants: array<int, mixed>}
     */
    protected function matrix(Product $product): array
    {
        $old = json_decode((string) old('matrix'), true);

        if (is_array($old)) {
            return $old;
        }

        $base = Currency::base();
        $currencies = $this->activeNonBaseCurrencies();

        return [
            'options' => $product->options ?? [],
            'variants' => $product->exists ? $product->variants->map(function (Variant $variant) use ($base, $currencies): array {
                $prices = [];
                $overrides = $variant->prices->keyBy(
                    fn ($price): string => strtoupper(trim((string) $price->currency))
                );

                foreach ($currencies as $code) {
                    $override = $overrides->get($code);

                    $prices[$code] = [
                        'price' => $override !== null ? Money::toDecimal($override->price, $code) : '',
                        'compare_at_price' => $override !== null
                            ? Money::toDecimal($override->compare_at_price, $code)
                            : '',
                    ];
                }

                return [
                    'id' => $variant->id,
                    'values' => array_values($variant->options ?? []),
                    'sku' => (string) $variant->sku,
                    'price' => Money::toDecimal($variant->price, $base),
                    'compare_at_price' => Money::toDecimal($variant->compare_at_price, $base),
                    'prices' => $prices,
                    'stock' => $variant->stock,
                    'original_stock' => $variant->stock,
                    'is_active' => $variant->is_active,
                ];
            })->all() : [],
        ];
    }

    /**
     * @return list<string>
     */
    protected function activeNonBaseCurrencies(): array
    {
        return Currency::activeNonBase();
    }
}
