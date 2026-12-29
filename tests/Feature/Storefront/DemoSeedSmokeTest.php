<?php

namespace Tests\Feature\Storefront;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Models\MediaItem;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\Currency;
use Tests\TestCase;

class DemoSeedSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('demo:seed')->assertSuccessful();
    }

    public function test_seeded_storefront_pages_render_in_english_and_vietnamese(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee('Still &amp; Grain', false)
            ->assertSee('Furniture for unhurried homes')
            ->assertSeeInOrder(['Made to stay', 'Why choose us', 'Most loved pieces', 'The quiet living collection', 'Featured categories', 'Latest news'])
            ->assertSee('Alder three-seat sofa')
            ->assertSee('Alder Yard');

        $this->get('/vi')
            ->assertOk()
            ->assertSee('Nội thất cho ngôi nhà thong thả')
            ->assertSee('Danh mục nổi bật')
            ->assertSee('href="/vi/about"', false)
            ->assertSee('Sofa ba chỗ Alder');

        $this->assertSame('USD', Currency::base());

        $this->get('/collections/all')->assertOk()->assertViewIs('frontend.pages.catalog')->assertSee('products');
        $this->get('/vi/collections/phong-khach')->assertOk()->assertSee('Sofa ba chỗ Alder');
        $this->get('/collections/living-room')->assertOk()->assertSee('Rowan lounge chair');
        $this->get('/products/alder-three-seat-sofa')
            ->assertOk()
            ->assertViewIs('frontend.pages.product')
            ->assertSee('$1,490.00')
            ->assertSee('Moss');
        $this->get('/vi/products/sofa-ba-cho-alder')->assertOk()->assertSee('Vải lanh');
        $this->get('/search?q=sofa')->assertOk()->assertViewIs('frontend.pages.search')->assertSee('Fenwick');
        $this->get('/cart')->assertOk()->assertViewIs('frontend.pages.cart');
        $this->get('/categories/journal')->assertOk()->assertViewIs('frontend.pages.category');
        $this->get('/posts/choosing-wood')->assertOk()->assertViewIs('frontend.pages.post');
        $this->get('/about')->assertOk()->assertViewIs('frontend.pages.page');
        $this->get('/vi/gioi-thieu')->assertOk()->assertViewIs('frontend.pages.page');
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found');
    }

    public function test_reseeding_is_idempotent(): void
    {
        $counts = fn (): array => [Product::query()->count(), Variant::query()->count(), MediaItem::query()->count(), Menu::query()->count(), Page::query()->count()];
        $before = $counts();

        $this->artisan('demo:seed')->assertSuccessful();

        $this->assertSame($before, $counts());
    }

    public function test_seeded_menus_resolve_category_urls(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertViewHas('navMenu', function (array $items): bool {
            return count($items) > 0
                && collect($items)->contains(fn (array $item) => is_string($item['url'] ?? null) && str_contains($item['url'], '/collections/'));
        });
    }

    public function test_customizer_copy_overrides_translated_defaults(): void
    {
        theme_setting()->set('hero_title', 'A custom headline');

        $this->get('/')->assertOk()->assertSee('A custom headline')->assertDontSee('Furniture for unhurried homes');
    }

    public function test_admin_customizer_and_menu_builder_expose_storefront_settings(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->get('/admin/customize')
            ->assertOk()
            ->assertSee('Store contact &amp; announcement', false)
            ->assertSee('Homepage slider')
            ->assertSee('Service promises')
            ->assertSee('Footer &amp; social links', false);

        $this->actingAs($admin, 'web')
            ->get('/admin/menus')
            ->assertOk()
            ->assertSee('Header main menu');

        $this->actingAs($admin, 'web')
            ->get('/admin/ecommerce/settings')
            ->assertOk()
            ->assertSee('ecommerce_base_currency', false);
    }
}
