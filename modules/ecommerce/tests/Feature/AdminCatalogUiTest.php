<?php

namespace Modules\Ecommerce\Tests\Feature;

use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductReview;
use Modules\Ecommerce\Models\Tag;

class AdminCatalogUiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->customer(admin: true), 'web');
    }

    public function test_product_create_and_edit_views_render_the_new_fields(): void
    {
        $variant = $this->variant();
        $product = $variant->product;

        $this->get(route('admin.ecommerce.products.create'))
            ->assertOk()
            ->assertSee('name="publish_at"', false)
            ->assertSee('name="tags"', false)
            ->assertSee('name="related_ids[]"', false)
            ->assertSee('name="upsell_ids[]"', false)
            ->assertSee('name="translations[0][meta_title]"', false)
            ->assertSee('name="translations[0][meta_description]"', false);

        $product->update(['publish_at' => now()->addDay()]);
        $product->translations()->first()->update(['meta_title' => 'SEO title']);

        $this->get(route('admin.ecommerce.products.edit', $product))
            ->assertOk()
            ->assertSee('name="publish_at"', false)
            ->assertSee('name="tags"', false)
            ->assertSee('value="SEO title"', false);
    }

    public function test_product_saves_publish_schedule_tags_relations_and_meta(): void
    {
        $related = $this->variant()->product;
        $upsell = $this->variant()->product;

        $payload = [
            'status' => 'published',
            'publish_at' => '2027-01-15T10:30',
            'tags' => ' Shoes, shoes , Boots ',
            'related_ids' => [$related->id],
            'upsell_ids' => [$upsell->id],
            'translations' => [[
                'locale' => 'en',
                'name' => 'Trail Boot',
                'slug' => '',
                'meta_title' => 'Trail Boot SEO',
                'meta_description' => 'Best trail boot.',
            ]],
            'matrix' => json_encode([
                'options' => [['name' => 'Size', 'values' => ['39']]],
                'variants' => [[
                    'values' => ['39'],
                    'sku' => 'UI-39',
                    'price' => '19.99',
                    'compare_at_price' => '',
                    'stock' => 5,
                    'is_active' => true,
                ]],
            ]),
        ];

        $this->post(route('admin.ecommerce.products.store'), $payload)->assertSessionHasNoErrors();

        $product = Product::query()->whereHas('translations', fn ($q) => $q->where('name', 'Trail Boot'))->sole();

        $this->assertSame('2027-01-15 10:30:00', $product->publish_at?->format('Y-m-d H:i:s'));
        $this->assertEqualsCanonicalizing(['Shoes', 'Boots'], $product->tags()->pluck('name')->all());
        $this->assertEqualsCanonicalizing(['shoes', 'boots'], Tag::query()->pluck('slug')->all());
        $this->assertSame([$related->id], $product->relatedProducts()->pluck('ecommerce_products.id')->all());
        $this->assertSame([$upsell->id], $product->upsells()->pluck('ecommerce_products.id')->all());

        $translation = $product->translations()->where('locale', 'en')->sole();
        $this->assertSame('Trail Boot SEO', $translation->meta_title);
        $this->assertSame('Best trail boot.', $translation->meta_description);

        // Update clears tags and relations when the fields are omitted.
        $payload['tags'] = '';
        unset($payload['related_ids'], $payload['upsell_ids']);
        $payload['matrix'] = json_encode([
            'options' => [['name' => 'Size', 'values' => ['39']]],
            'variants' => [[
                'id' => $product->variants()->sole()->id,
                'values' => ['39'],
                'sku' => 'UI-39',
                'price' => '25.00',
                'compare_at_price' => '',
                'stock' => 5,
                'original_stock' => 5,
                'is_active' => true,
            ]],
        ]);

        $this->put(route('admin.ecommerce.products.update', $product), $payload)->assertSessionHasNoErrors();

        $this->assertSame(0, $product->tags()->count());
        $this->assertSame(0, $product->relatedProducts()->count());
        $this->assertSame(0, $product->upsells()->count());
        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $product->variants()->sole()->id,
            'old_price' => 1999,
            'new_price' => 2500,
        ]);

        $this->get(route('admin.ecommerce.products.edit', $product))
            ->assertOk()
            ->assertSee('UI-39');
    }

    public function test_reviews_can_be_filtered_approved_rejected_and_deleted(): void
    {
        $variant = $this->variant();
        $product = $variant->product;
        $first = ProductReview::query()->create([
            'product_id' => $product->id,
            'user_id' => $this->customer()->id,
            'rating' => 5,
            'title' => 'Great',
            'body' => 'Really great boot.',
            'is_approved' => false,
        ]);
        $second = ProductReview::query()->create([
            'product_id' => $product->id,
            'user_id' => $this->customer()->id,
            'rating' => 3,
            'title' => 'Okay',
            'body' => 'It is fine.',
            'is_approved' => false,
        ]);

        $this->get(route('admin.ecommerce.reviews.index'))
            ->assertOk()
            ->assertSee('Great')
            ->assertSee('Okay');

        $this->get(route('admin.ecommerce.reviews.index', ['status' => 'approved']))
            ->assertOk()
            ->assertDontSee('Great');

        $this->put(route('admin.ecommerce.reviews.approve', $first))->assertRedirect()->assertSessionHas('success');
        $this->assertTrue($first->fresh()->is_approved);
        $this->assertSame(1, $product->fresh()->rating_count);
        $this->assertSame(5.0, $product->fresh()->rating_avg);

        $this->get(route('admin.ecommerce.reviews.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Great')
            ->assertDontSee('Okay');

        $this->put(route('admin.ecommerce.reviews.approve', $second))->assertSessionHas('success');
        $this->assertSame(2, $product->fresh()->rating_count);
        $this->assertSame(4.0, $product->fresh()->rating_avg);

        $this->put(route('admin.ecommerce.reviews.reject', $second))->assertSessionHas('success');
        $this->assertFalse($second->fresh()->is_approved);
        $this->assertSame(1, $product->fresh()->rating_count);
        $this->assertSame(5.0, $product->fresh()->rating_avg);

        $this->delete(route('admin.ecommerce.reviews.destroy', $first))->assertSessionHas('success');
        $this->assertNull($first->fresh());
        $this->assertSame(0, $product->fresh()->rating_count);
        $this->assertSame(0.0, $product->fresh()->rating_avg);
    }

    public function test_review_moderation_requires_permission(): void
    {
        $variant = $this->variant();
        $review = ProductReview::query()->create([
            'product_id' => $variant->product_id,
            'user_id' => $this->customer()->id,
            'rating' => 4,
            'is_approved' => false,
        ]);

        $this->actingAs($this->customer(), 'web');

        $this->get(route('admin.ecommerce.reviews.index'))->assertForbidden();
        $this->put(route('admin.ecommerce.reviews.approve', $review))->assertForbidden();
        $this->put(route('admin.ecommerce.reviews.reject', $review))->assertForbidden();
        $this->delete(route('admin.ecommerce.reviews.destroy', $review))->assertForbidden();
    }
}
