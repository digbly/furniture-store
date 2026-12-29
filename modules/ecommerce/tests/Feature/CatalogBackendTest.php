<?php

namespace Modules\Ecommerce\Tests\Feature;

use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductPriceHistory;
use Modules\Ecommerce\Models\ProductReview;
use Modules\Ecommerce\Models\Tag;
use Modules\Ecommerce\Services\CatalogPublicationService;
use Modules\Ecommerce\Services\PriceHistoryService;
use Modules\Ecommerce\Services\ProductBulkService;
use Modules\Ecommerce\Services\ProductCsvService;
use Modules\Ecommerce\Services\ReviewService;

class CatalogBackendTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_published_scope_respects_publish_at_and_due_products_are_published(): void
    {
        Carbon::setTestNow('2026-12-28 10:00:00');

        $always = $this->product(['status' => 'published', 'publish_at' => null]);
        $past = $this->product(['status' => 'published', 'publish_at' => now()->subMinute()]);
        $future = $this->product(['status' => 'published', 'publish_at' => now()->addHour()]);
        $draftDue = $this->product(['status' => 'draft', 'publish_at' => now()->subMinute()]);
        $draftFuture = $this->product(['status' => 'draft', 'publish_at' => now()->addHour()]);
        $draftNoDate = $this->product(['status' => 'draft', 'publish_at' => null]);

        $publishedIds = Product::query()->published()->pluck('id')->all();
        sort($publishedIds);
        $expected = [$always->id, $past->id];
        sort($expected);

        $this->assertSame($expected, $publishedIds);
        $this->assertNotNull($future->publish_at);

        $service = app(CatalogPublicationService::class);
        $this->assertSame(1, $service->publishDue());

        $this->assertSame('published', $draftDue->fresh()->status);
        $this->assertSame('draft', $draftFuture->fresh()->status);
        $this->assertSame('draft', $draftNoDate->fresh()->status);
        $this->assertSame(1, Product::query()->published()->where('id', $draftDue->id)->count());

        // Scheduling a draft for the past makes it due on the next run.
        $service->schedule($draftFuture, now()->subSecond());
        $this->assertSame(1, $service->publishDue());
        $this->assertSame('published', $draftFuture->fresh()->status);
    }

    public function test_tags_seo_translation_and_related_upsell_relations(): void
    {
        $product = $this->product([
            'brand' => 'Acme',
            'meta_title' => 'SEO title',
            'meta_description' => 'SEO description',
        ]);
        $relatedA = $this->product();
        $relatedB = $this->product();
        $upsell = $this->product();

        $tag = Tag::query()->create(['name' => 'Running Shoes']);
        $this->assertSame('running-shoes', $tag->slug);
        $product->tags()->attach($tag->id);

        $this->assertCount(1, $product->fresh()->tags);
        $this->assertSame($tag->id, $product->fresh()->tags->first()->id);
        $this->assertSame(1, $tag->products()->count());

        $product->syncRelated([$relatedA->id, $relatedB->id, $product->id]);
        $product->syncUpsells([$upsell->id]);
        $product->addRelated($relatedA->id); // idempotent

        $fresh = $product->fresh();
        $this->assertSame([$relatedA->id, $relatedB->id], $fresh->relatedProducts()->pluck('ecommerce_products.id')->all());
        $this->assertSame([$upsell->id], $fresh->upsells()->pluck('ecommerce_products.id')->all());

        $product->syncRelated([$relatedB->id]);
        $this->assertSame([$relatedB->id], $product->fresh()->relatedProducts()->pluck('ecommerce_products.id')->all());
        $this->assertSame([$upsell->id], $product->fresh()->upsells()->pluck('ecommerce_products.id')->all());

        $translation = $product->fresh()->translate('en');
        $this->assertSame('SEO title', $translation->meta_title);
        $this->assertSame('SEO description', $translation->meta_description);
    }

    public function test_review_submission_approval_rejection_and_rating_recalculation(): void
    {
        $product = $this->product();
        $service = app(ReviewService::class);

        try {
            $service->submit($product, null, 0);
            $this->fail('Rating below 1 should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        try {
            $service->submit($product, null, 6);
            $this->fail('Rating above 5 should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $first = $service->submit($product, 'user-1', 5, 'Great', 'Fits well');
        $second = $service->submit($product, 'user-2', 3);
        $this->assertFalse($first->is_approved);
        $this->assertSame(0, $product->fresh()->rating_count);

        try {
            $service->submit($product, 'user-1', 4);
            $this->fail('Duplicate review by same user should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $service->approve($first);
        $product->refresh();
        $this->assertSame(1, $product->rating_count);
        $this->assertEquals(5.0, $product->rating_avg);

        $service->approve($second);
        $product->refresh();
        $this->assertSame(2, $product->rating_count);
        $this->assertEquals(4.0, $product->rating_avg);
        $this->assertCount(2, $service->approvedFor($product));

        $service->reject($first->fresh());
        $product->refresh();
        $this->assertSame(1, $product->rating_count);
        $this->assertEquals(3.0, $product->rating_avg);
        $this->assertSame(1, ProductReview::query()->where('is_approved', true)->count());
        $this->assertCount(1, $service->approvedFor($product));
    }

    public function test_price_history_records_variant_price_changes(): void
    {
        $variant = $this->variant(price: 1000);
        $service = app(PriceHistoryService::class);

        $entry = $service->record($variant, 1000, 1200, 'admin-1');
        $this->assertSame($variant->id, $entry->variant_id);
        $this->assertSame(1000, $entry->old_price);
        $this->assertSame(1200, $entry->new_price);
        $this->assertSame('admin-1', $entry->changed_by);

        $changed = $service->recordVariantChange($variant, ['price' => 1500, 'stock' => 5], 'admin-2');
        $this->assertInstanceOf(ProductPriceHistory::class, $changed);
        $this->assertSame(1000, $changed->old_price);
        $this->assertSame(1500, $changed->new_price);

        $this->assertNull($service->recordVariantChange($variant, ['price' => 1000]));
        $this->assertNull($service->recordVariantChange($variant, ['stock' => 9]));

        $this->assertSame(2, ProductPriceHistory::query()->where('variant_id', $variant->id)->count());
        $this->assertCount(2, $service->historyFor($variant));
        $this->assertSame(2, $variant->product->fresh()->priceHistory()->count());
    }

    public function test_csv_export_and_import_creates_updates_and_skips_bad_rows(): void
    {
        $service = app(ProductCsvService::class);

        $product = $this->product(['name' => 'Trail Boot', 'slug' => 'trail-boot', 'brand' => 'Acme']);
        $product->variants()->create([
            'sku' => 'TB-1', 'price' => 1000, 'compare_at_price' => 1250, 'stock' => 4, 'is_active' => true,
        ]);

        $csv = $service->export(Product::query()->with(['translations', 'variants'])->get());
        $lines = array_values(array_filter(array_map('trim', explode("\n", trim($csv)))));
        $this->assertSame('product_id,status,name,slug,brand,sku,price,compare_at_price,stock,is_active', $lines[0]);
        $this->assertStringContainsString($product->id, $lines[1]);
        $this->assertStringContainsString('TB-1', $lines[1]);
        $this->assertStringContainsString('10.00', $lines[1]);
        $this->assertStringContainsString('12.50', $lines[1]);

        $importCsv = implode("\n", [
            'product_id,status,name,slug,brand,sku,price,compare_at_price,stock,is_active',
            ',published,Imported Boot,imported-boot,NewBrand,IMP-1,15.99,19.99,3,1',
            ',,Bad Row,,,BAD-1,not-money,,1,1',
            ',,Missing Price,,,BAD-2,,,1,1',
        ]);

        $summary = $service->import($importCsv);

        $this->assertSame(1, $summary['created']);
        $this->assertSame(0, $summary['updated']);
        $this->assertSame(2, $summary['skipped']);
        $this->assertCount(2, $summary['errors']);

        $imported = Product::query()->whereHas('variants', fn ($q) => $q->where('sku', 'IMP-1'))->with('translations', 'variants')->sole();
        $this->assertSame('published', $imported->status);
        $this->assertSame('NewBrand', $imported->brand);
        $this->assertSame('Imported Boot', $imported->translate('en')->name);
        $this->assertSame('imported-boot', $imported->translate('en')->slug);
        $this->assertSame(1599, $imported->variants->first()->price);
        $this->assertSame(1999, $imported->variants->first()->compare_at_price);
        $this->assertSame(3, $imported->variants->first()->stock);
        $this->assertTrue($imported->variants->first()->is_active);
        $this->assertNull(Product::query()->whereHas('variants', fn ($q) => $q->where('sku', 'BAD-1'))->first());
        $this->assertNull(Product::query()->whereHas('variants', fn ($q) => $q->where('sku', 'BAD-2'))->first());

        // Update the existing variant and product by SKU.
        $updateCsv = implode("\n", [
            'product_id,status,name,slug,brand,sku,price,compare_at_price,stock,is_active',
            ',,Updated Boot,,UpdatedBrand,TB-1,12.50,,9,0',
        ]);

        $updateSummary = $service->import($updateCsv);
        $this->assertSame(0, $updateSummary['created']);
        $this->assertSame(1, $updateSummary['updated']);
        $this->assertSame(0, $updateSummary['skipped']);

        $variant = $product->fresh()->variants()->where('sku', 'TB-1')->sole();
        $this->assertSame(1250, $variant->price);
        $this->assertSame(9, $variant->stock);
        $this->assertFalse($variant->is_active);
        $this->assertSame('Updated Boot', $product->fresh()->translate('en')->name);
        $this->assertSame('UpdatedBrand', $product->fresh()->brand);
    }

    public function test_bulk_status_update_and_delete(): void
    {
        $a = $this->product(['status' => 'draft']);
        $b = $this->product(['status' => 'draft']);
        $c = $this->product(['status' => 'draft']);

        $service = app(ProductBulkService::class);
        $this->assertSame(2, $service->updateStatus([$a->id, $b->id], 'published'));
        $this->assertSame('published', $a->fresh()->status);
        $this->assertSame('published', $b->fresh()->status);
        $this->assertSame('draft', $c->fresh()->status);

        $this->assertSame(1, $service->bulkUpdateStatus([$c->id], 'published'));
        $this->assertSame('published', $c->fresh()->status);

        try {
            $service->updateStatus([$a->id], 'archived');
            $this->fail('Unknown status should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->assertSame(2, $service->bulkDelete([$a->id, $b->id, 'missing-id']));
        $this->assertNull(Product::query()->find($a->id));
        $this->assertNull(Product::query()->find($b->id));
        $this->assertNotNull(Product::query()->find($c->id));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function product(array $attributes = []): Product
    {
        $name = $attributes['name'] ?? 'Boot';
        $slug = $attributes['slug'] ?? 'boot-'.uniqid();

        $product = Product::query()->create(array_merge([
            'status' => 'published',
        ], array_diff_key($attributes, array_flip(['name', 'slug', 'meta_title', 'meta_description']))));

        $product->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => $slug,
            'meta_title' => $attributes['meta_title'] ?? null,
            'meta_description' => $attributes['meta_description'] ?? null,
        ]);

        return $product;
    }
}
