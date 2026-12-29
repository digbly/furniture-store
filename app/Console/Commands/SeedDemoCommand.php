<?php

namespace App\Console\Commands;

use App\Support\MenuSources\CategoryMenuSource;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Blog\Enums\PostStatus;
use Digbly\Core\Blog\Models\Category as BlogCategory;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\MediaItem;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Menus\MenuItem;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Models\Pages\PageBlock;
use Digbly\Core\Models\Pages\PageTranslation;
use Digbly\Core\Models\Setting as SettingModel;
use Digbly\Core\Models\SettingTranslation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\CategoryTranslation;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductTranslation;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Models\Variant;
use Nwidart\Modules\Facades\Module;
use Throwable;

class SeedDemoCommand extends Command
{
    protected $signature = 'demo:seed';

    protected $description = 'Seed the furniture demo store from the bundled dataset and original artwork';

    /** @var array<string, Category> */
    protected array $categories = [];

    /** @var array<string, BlogCategory> */
    protected array $blogCategories = [];

    protected string $dataPath;

    public function handle(): int
    {
        $this->dataPath = database_path('data/furniture-store');
        $jsonPath = $this->dataPath.'/store.json';

        if (! is_file($jsonPath)) {
            $this->components->error("Demo dataset not found at {$jsonPath}");

            return self::FAILURE;
        }

        $data = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

        Module::find('Ecommerce')?->enable();

        foreach (['en' => 'English', 'vi' => 'Tiếng Việt'] as $code => $name) {
            Language::query()->firstOrCreate(['code' => $code], ['name' => $name, 'is_default' => $code === 'en']);
        }

        $this->components->info('Seeding Furniture demo store...');

        $this->seedSettings($data['settings'] ?? []);
        $this->seedThemeSettings($data['theme_settings'] ?? []);
        $this->seedCategories($data['categories'] ?? []);
        $this->seedProducts($data['products'] ?? []);
        $this->seedCoupons($data['coupons'] ?? []);
        $this->seedPaymentMethods($data['payment_methods'] ?? []);
        $this->seedShipping($data['shipping_zones'] ?? []);
        $this->seedBlog($data['blog_categories'] ?? [], $data['posts'] ?? []);
        $this->seedPages($data['pages'] ?? []);
        $this->seedMenus($data['menus'] ?? []);

        Setting::locale('en');

        $this->components->info('Furniture demo store seeded successfully.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function seedSettings(array $settings): void
    {
        foreach (['sitename', 'multiple_language', 'language', 'ecommerce_base_currency'] as $key) {
            if (array_key_exists($key, $settings)) {
                Setting::set($key, $settings[$key]);
            }
        }

        foreach (($settings['translations'] ?? []) as $locale => $values) {
            foreach ($values as $key => $value) {
                $this->translatedSetting((string) $locale, (string) $key, (string) $value);
            }
        }
    }

    protected function translatedSetting(string $locale, string $key, string $value): void
    {
        Setting::locale($locale)->set($key, $value);

        $setting = SettingModel::query()->where('code', $key)->first();

        if (! $setting) {
            return;
        }

        SettingTranslation::query()->updateOrCreate(
            ['setting_id' => $setting->getKey(), 'locale' => $locale],
            ['lang_value' => $value],
        );
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function seedThemeSettings(array $settings): void
    {
        foreach ($settings as $key => $value) {
            theme_setting()->set($key, $value);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $categories
     */
    protected function seedCategories(array $categories): void
    {
        $this->categories = [];
        $parentMap = [];

        foreach ($categories as $data) {
            $slug = (string) $data['slug'];
            $existing = CategoryTranslation::query()
                ->where('locale', 'en')
                ->where('slug', $slug)
                ->first();
            $category = $existing ? Category::query()->find($existing->category_id) : null;
            $category ??= new Category;

            $parentSlug = $data['parent'] ?? null;
            $category->parent_id = $parentSlug ? ($this->categories[$parentSlug] ?? null)?->getKey() : null;
            $category->position = (int) ($data['position'] ?? 0);
            $category->save();

            foreach (($data['translations'] ?? []) as $locale => $translation) {
                CategoryTranslation::query()->updateOrCreate(
                    ['category_id' => $category->getKey(), 'locale' => $locale],
                    [
                        'name' => $translation['name'],
                        'slug' => $translation['slug'],
                        'description' => $translation['description'] ?? null,
                    ],
                );
            }

            $this->categories[$slug] = $category;
            $parentMap[$slug] = $parentSlug;
        }

        // Resolve parents in a second pass so child entries can appear before parents.
        foreach ($parentMap as $slug => $parentSlug) {
            if ($parentSlug && isset($this->categories[$parentSlug])) {
                $this->categories[$slug]->update(['parent_id' => $this->categories[$parentSlug]->getKey()]);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $products
     */
    protected function seedProducts(array $products): void
    {
        foreach ($products as $data) {
            $slug = (string) $data['slug'];
            $existing = ProductTranslation::query()
                ->where('locale', 'en')
                ->where('slug', $slug)
                ->first();
            $product = $existing ? Product::query()->find($existing->product_id) : null;
            $product ??= new Product;

            $product->status = $data['status'] ?? Product::STATUS_PUBLISHED;
            $product->brand = $data['brand'] ?? null;
            $product->options = $data['options'] ?? [];
            $product->rating_avg = $data['rating_avg'] ?? 0;
            $product->rating_count = $data['rating_count'] ?? 0;
            $product->publish_at = null;
            $product->images = array_map(
                fn (string $image): string => $this->mediaId(
                    $image,
                    'Furniture demo '.pathinfo($image, PATHINFO_FILENAME),
                    (string) ($data['translations']['en']['name'] ?? $slug),
                ),
                $data['images'] ?? [],
            );
            $product->save();

            foreach (($data['translations'] ?? []) as $locale => $translation) {
                ProductTranslation::query()->updateOrCreate(
                    ['product_id' => $product->getKey(), 'locale' => $locale],
                    [
                        'name' => $translation['name'],
                        'slug' => $translation['slug'],
                        'description' => $translation['description'] ?? null,
                        'content' => $translation['content'] ?? null,
                        'meta_title' => $translation['meta_title'] ?? null,
                        'meta_description' => $translation['meta_description'] ?? null,
                    ],
                );
            }

            $categoryIds = [];

            foreach (($data['categories'] ?? []) as $categorySlug) {
                if (isset($this->categories[$categorySlug])) {
                    $categoryIds[] = $this->categories[$categorySlug]->getKey();
                }
            }

            if ($categoryIds !== []) {
                $product->categories()->syncWithoutDetaching($categoryIds);
            }

            foreach (($data['variants'] ?? []) as $variant) {
                Variant::query()->updateOrCreate(
                    ['sku' => $variant['sku']],
                    [
                        'product_id' => $product->getKey(),
                        'options' => $variant['options'] ?? [],
                        'price' => (int) $variant['price'],
                        'compare_at_price' => $variant['compare_at_price'] !== null ? (int) $variant['compare_at_price'] : null,
                        'stock' => (int) ($variant['stock'] ?? 0),
                        'allow_backorder' => (bool) ($variant['allow_backorder'] ?? false),
                        'low_stock_threshold' => $variant['low_stock_threshold'] ?? null,
                        'is_active' => (bool) ($variant['is_active'] ?? true),
                        'position' => (int) ($variant['position'] ?? 0),
                    ],
                );
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $coupons
     */
    protected function seedCoupons(array $coupons): void
    {
        foreach ($coupons as $coupon) {
            $days = (int) ($coupon['expires_in_days'] ?? 0);

            Coupon::query()->updateOrCreate(
                ['code' => $coupon['code']],
                [
                    'type' => $coupon['type'],
                    'value' => (int) $coupon['value'],
                    'min_subtotal' => $coupon['min_subtotal'] !== null ? (int) $coupon['min_subtotal'] : null,
                    'max_discount' => $coupon['max_discount'] !== null ? (int) $coupon['max_discount'] : null,
                    'usage_limit' => $coupon['usage_limit'] ?? null,
                    'per_user_limit' => $coupon['per_user_limit'] ?? null,
                    'free_shipping' => (bool) ($coupon['free_shipping'] ?? false),
                    'auto_apply' => (bool) ($coupon['auto_apply'] ?? false),
                    'stackable' => (bool) ($coupon['stackable'] ?? false),
                    'starts_at' => null,
                    'expires_at' => $days > 0 ? now()->addDays($days) : null,
                    'is_active' => (bool) ($coupon['is_active'] ?? true),
                ],
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $methods
     */
    protected function seedPaymentMethods(array $methods): void
    {
        foreach ($methods as $data) {
            $method = PaymentMethod::query()->firstOrNew(['driver' => $data['driver']]);
            $method->config = $data['config'] ?? [];
            $method->is_active = (bool) ($data['is_active'] ?? true);
            $method->position = (int) ($data['position'] ?? 0);
            $method->save();

            foreach (($data['translations'] ?? []) as $locale => $translation) {
                $method->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $translation['name'],
                        'instructions' => $translation['instructions'] ?? null,
                    ],
                );
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $zones
     */
    protected function seedShipping(array $zones): void
    {
        foreach ($zones as $zoneData) {
            $zone = ShippingZone::query()->updateOrCreate(
                ['name' => $zoneData['name']],
                [
                    'countries' => $zoneData['countries'] ?? [],
                    'regions' => $zoneData['regions'] ?? null,
                    'is_active' => (bool) ($zoneData['is_active'] ?? true),
                    'position' => (int) ($zoneData['position'] ?? 0),
                ],
            );

            foreach (($zoneData['rates'] ?? []) as $rate) {
                ShippingRate::query()->updateOrCreate(
                    ['zone_id' => $zone->getKey(), 'name' => $rate['name']],
                    [
                        'type' => $rate['type'],
                        'price' => (int) ($rate['price'] ?? 0),
                        'min_subtotal' => $rate['min_subtotal'] !== null ? (int) $rate['min_subtotal'] : null,
                        'max_subtotal' => $rate['max_subtotal'] !== null ? (int) $rate['max_subtotal'] : null,
                        'is_active' => (bool) ($rate['is_active'] ?? true),
                        'position' => (int) ($rate['position'] ?? 0),
                    ],
                );
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $categories
     * @param  array<int, array<string, mixed>>  $posts
     */
    protected function seedBlog(array $categories, array $posts): void
    {
        $this->blogCategories = [];

        foreach ($categories as $data) {
            $slug = (string) $data['slug'];
            $existing = BlogCategory::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $slug))
                ->first();
            $category = $existing ?? BlogCategory::query()->create(['parent_id' => null, 'is_home' => false]);
            $category->update(['is_home' => false]);

            foreach (($data['translations'] ?? []) as $locale => $translation) {
                $category->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $translation['name'],
                        'slug' => $translation['slug'],
                        'description' => $translation['description'] ?? null,
                    ],
                );
            }

            $this->blogCategories[$slug] = $category;
        }

        $author = User::query()->first();

        if (! $author) {
            $author = User::query()->firstOrCreate(
                ['email' => 'test@example.com'],
                ['name' => 'Test User', 'password' => bcrypt('password')],
            );
        }

        foreach ($posts as $data) {
            $slug = (string) $data['slug'];
            $existing = Post::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $slug))
                ->first();
            $post = $existing ?? new Post;

            $post->status = PostStatus::Published;
            $post->views = (int) ($data['views'] ?? 0);
            $post->user_id = $author->getKey();
            $post->save();

            foreach (($data['translations'] ?? []) as $locale => $translation) {
                $post->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => $translation['title'],
                        'slug' => $translation['slug'],
                        'description' => $translation['description'] ?? null,
                        'content' => $translation['content'] ?? null,
                    ],
                );
            }

            $this->attachThumbnail($post, (string) ($data['image'] ?? ''));

            $categoryIds = [];

            foreach (($data['categories'] ?? []) as $categorySlug) {
                if (isset($this->blogCategories[$categorySlug])) {
                    $categoryIds[] = $this->blogCategories[$categorySlug]->getKey();
                }
            }

            if ($categoryIds !== []) {
                $post->categories()->syncWithoutDetaching($categoryIds);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $pages
     */
    protected function seedPages(array $pages): void
    {
        $homePage = null;

        foreach ($pages as $data) {
            $slug = (string) $data['slug'];
            $existing = PageTranslation::query()->where('slug', $slug)->first();
            $page = $existing ? Page::query()->find($existing->page_id) : null;

            if (! $page) {
                $page = Page::query()->create([
                    'status' => PageStatus::Published,
                    'template' => $data['template'] ?? null,
                ]);
            } else {
                $page->update([
                    'status' => PageStatus::Published,
                    'template' => $data['template'] ?? null,
                ]);
            }

            foreach (($data['translations'] ?? []) as $locale => $translation) {
                $page->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => $translation['title'],
                        'slug' => $translation['slug'],
                        'description' => $translation['description'] ?? null,
                        'content' => $translation['content'] ?? null,
                    ],
                );
            }

            foreach (($data['blocks'] ?? []) as $blockData) {
                $block = PageBlock::query()->updateOrCreate(
                    ['page_id' => $page->getKey(), 'block' => $blockData['block']],
                    [
                        'container' => $blockData['container'] ?? 'content',
                        'display_order' => (int) ($blockData['display_order'] ?? 1),
                        'data' => $blockData['data'] ?? [],
                    ],
                );

                foreach (($blockData['translations'] ?? []) as $locale => $translation) {
                    $block->translations()->updateOrCreate(
                        ['locale' => $locale],
                        [
                            'label' => $translation['label'] ?? null,
                            'fields' => $translation['fields'] ?? [],
                        ],
                    );
                }
            }

            if (($data['template'] ?? null) === 'landing' || $slug === 'home') {
                $homePage = $page;
            }
        }

        if ($homePage !== null) {
            theme_setting()->set('home_page', $homePage->getKey());
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $menus
     */
    protected function seedMenus(array $menus): void
    {
        $locations = [];

        foreach ($menus as $data) {
            $menu = Menu::query()->firstOrCreate(['name' => $data['name']]);
            $this->seedMenuItems($menu, null, $data['items'] ?? []);

            if (isset($data['location'])) {
                $locations[$data['location']] = $menu->getKey();
            }
        }

        if ($locations !== []) {
            Setting::set('nav_location', $locations);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function seedMenuItems(Menu $menu, ?string $parentId, array $items): void
    {
        foreach ($items as $item) {
            $type = $item['type'] ?? 'custom';
            $link = $type === 'custom' ? ($item['link'] ?? null) : null;
            $menuableType = null;
            $menuableId = null;

            if ($type === 'category' && isset($this->categories[$item['category'] ?? ''])) {
                $menuableType = CategoryMenuSource::class;
                $menuableId = $this->categories[$item['category']]->getKey();
            }

            $model = MenuItem::query()->updateOrCreate(
                [
                    'menu_id' => $menu->getKey(),
                    'parent_id' => $parentId,
                    'box_key' => $item['box_key'] ?? 'custom',
                    'link' => $link,
                    'menuable_type' => $menuableType,
                    'menuable_id' => $menuableId,
                ],
                [
                    'target' => $item['target'] ?? '_self',
                    'is_home' => (bool) ($item['is_home'] ?? false),
                    'icon' => $item['icon'] ?? null,
                    'display_order' => (int) ($item['display_order'] ?? 0),
                ],
            );

            foreach (($item['translations'] ?? []) as $locale => $label) {
                $model->translations()->updateOrCreate(
                    ['locale' => $locale],
                    ['label' => $label],
                );
            }

            if (! empty($item['children'])) {
                $this->seedMenuItems($menu, $model->getKey(), $item['children']);
            }
        }
    }

    protected function attachThumbnail(Post $post, string $relativePath): void
    {
        $path = $this->dataPath.'/images/'.$relativePath;

        if ($relativePath === '' || ! is_file($path) || $post->getFirstMedia('thumb') !== null) {
            return;
        }

        $post->addMedia($path)->preservingOriginal()->toMediaCollection('thumb');
    }

    /**
     * Resolve a bundled image into a MediaItem id, reusing idempotently.
     */
    protected function mediaId(string $relativePath, string $title, string $alt): string
    {
        $relativePath = ltrim($relativePath, '/');
        $path = $this->dataPath.'/images/'.$relativePath;
        $fallback = '/images/furniture-store/placeholder.jpg';

        if (! is_file($path)) {
            return $fallback;
        }

        try {
            $item = MediaItem::query()->firstOrCreate(
                ['title' => $title],
                ['alt' => $alt],
            );

            if ($item->alt !== $alt) {
                $item->update(['alt' => $alt]);
            }

            $expectedFile = basename($relativePath);
            $media = $item->getFirstMedia('default');

            if ($media !== null && $media->file_name !== $expectedFile) {
                $item->clearMediaCollection('default');
                $media = null;
            }

            if ($media === null) {
                $tempDir = storage_path('framework/demo-seed');
                File::ensureDirectoryExists($tempDir);
                $tempPath = $tempDir.'/'.uniqid('furniture-store-').'-'.$expectedFile;

                if (@copy($path, $tempPath)) {
                    try {
                        $item->addMedia($tempPath)
                            ->usingFileName($expectedFile)
                            ->toMediaCollection('default');
                    } catch (Throwable) {
                        // Image conversions may be unavailable on some servers; the
                        // original file is still stored by the media library.
                    } finally {
                        @unlink($tempPath);
                    }
                }

                $item->refresh();
            }

            if (! $item->getFirstMedia('default')) {
                return $fallback;
            }

            return (string) $item->getKey();
        } catch (Throwable) {
            return $fallback;
        }
    }
}
