<?php

namespace Modules\Ecommerce\Tests\Feature;

use Digbly\Core\Facades\Setting;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductPriceHistory;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Models\VariantPrice;
use Modules\Ecommerce\Services\PriceHistoryService;
use Modules\Ecommerce\Services\ProductCsvService;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

class MultiCurrencyProductTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->currency('VND', '25000');
        $this->currency('JPY', '150');
    }

    public function test_product_form_renders_non_base_currency_inputs_and_round_trips_old_matrix(): void
    {
        $admin = $this->customer(admin: true);
        $variant = $this->makeVariant();
        $product = $variant->product;

        VariantPrice::query()->create([
            'variant_id' => $variant->id,
            'currency' => 'VND',
            'price' => 300000,
            'compare_at_price' => 350000,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.products.create'))
            ->assertOk()
            ->assertSee(__('ecommerce.products.prices'))
            ->assertSee(__('ecommerce.products.price_currency', ['currency' => 'VND']))
            ->assertSee(__('ecommerce.products.compare_at_price_currency', ['currency' => 'VND']))
            ->assertSee(__('ecommerce.products.price_currency', ['currency' => 'JPY']))
            ->assertSee(__('ecommerce.products.auto_price', ['base' => 'USD', 'currency' => 'VND']))
            ->assertSee("variant.prices['VND'].price", false)
            ->assertSee("variant.prices['JPY'].compare_at_price", false)
            ->assertDontSee('Price (VND, 0.00)')
            ->assertDontSee('Price (JPY, 0.00)');

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.products.edit', $product))
            ->assertOk()
            ->assertSee('300000')
            ->assertSee('350000');

        $submitted = [
            'options' => [['name' => 'Size', 'values' => ['39']]],
            'variants' => [[
                'values' => ['39'],
                'sku' => 'BAD-ROUNDTRIP',
                'price' => 'not-money',
                'compare_at_price' => '',
                'stock' => 5,
                'is_active' => true,
                'prices' => [
                    'VND' => ['price' => '300000', 'compare_at_price' => '350000'],
                    'JPY' => ['price' => '2000', 'compare_at_price' => ''],
                ],
            ]],
        ];

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload($submitted['variants'], $submitted['options']))
            ->assertSessionHasErrors('variants.0.price');

        $response = $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.products.create'))
            ->assertOk();

        $html = str_replace('\u0022', '"', $response->getContent());
        $this->assertStringContainsString(
            '"prices":{"VND":{"price":"300000","compare_at_price":"350000"},"JPY":{"price":"2000","compare_at_price":""}}',
            $html
        );
    }

    public function test_saving_base_and_explicit_currency_prices_including_zero_override(): void
    {
        $admin = $this->customer(admin: true);

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'MC-1',
                'price' => '19.99',
                'compare_at_price' => '29.99',
                'stock' => 5,
                'is_active' => true,
                'prices' => [
                    'VND' => ['price' => '0', 'compare_at_price' => ''],
                    'JPY' => ['price' => '3000', 'compare_at_price' => '3500'],
                ],
            ]]))
            ->assertSessionHasNoErrors();

        $product = Product::query()->with('variants.prices')->sole();
        $variant = $product->variants->sole();

        $this->assertSame(1999, $variant->price);
        $this->assertSame(2999, $variant->compare_at_price);

        $this->assertDatabaseHas('ecommerce_variant_prices', [
            'variant_id' => $variant->id,
            'currency' => 'VND',
            'price' => 0,
            'compare_at_price' => null,
        ]);
        $this->assertDatabaseHas('ecommerce_variant_prices', [
            'variant_id' => $variant->id,
            'currency' => 'JPY',
            'price' => 3000,
            'compare_at_price' => 3500,
        ]);

        $this->assertSame(0, $variant->priceFor('VND'));
        $this->assertNull($variant->compareAtPriceFor('VND'));
        $this->assertSame(3000, $variant->priceFor('JPY'));
        $this->assertSame(3500, $variant->compareAtPriceFor('JPY'));
    }

    public function test_blank_override_deletes_existing_and_preserves_inactive_currency_override(): void
    {
        $this->currency('EUR', '1', false);

        $admin = $this->customer(admin: true);

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'MC-2',
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => 5,
                'is_active' => true,
                'prices' => [
                    'VND' => ['price' => '123456', 'compare_at_price' => '200000'],
                    'JPY' => ['price' => '1500', 'compare_at_price' => '2000'],
                ],
            ]]))
            ->assertSessionHasNoErrors();

        $product = Product::query()->with('variants')->sole();
        $variant = $product->variants->sole();

        VariantPrice::query()->create([
            'variant_id' => $variant->id,
            'currency' => 'EUR',
            'price' => 999,
            'compare_at_price' => null,
        ]);

        $this->actingAs($admin, 'web')
            ->put(route('admin.ecommerce.products.update', $product), $this->productPayload([[
                'id' => $variant->id,
                'values' => ['39'],
                'sku' => 'MC-2',
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => 5,
                'original_stock' => 5,
                'is_active' => true,
                'prices' => [
                    'VND' => ['price' => '', 'compare_at_price' => ''],
                    'JPY' => ['price' => '2000', 'compare_at_price' => '2500'],
                ],
            ]]))
            ->assertSessionHasNoErrors();

        $variant = $variant->fresh()->load('prices');

        $this->assertNull(VariantPrice::query()->where('variant_id', $variant->id)->where('currency', 'VND')->first());
        $this->assertSame(2000, VariantPrice::query()->where('variant_id', $variant->id)->where('currency', 'JPY')->value('price'));
        $this->assertSame(999, VariantPrice::query()->where('variant_id', $variant->id)->where('currency', 'EUR')->value('price'));

        $this->assertSame(250000, $variant->priceFor('VND'));
        $this->assertSame(2000, $variant->priceFor('JPY'));
        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $variant->id,
            'currency' => 'VND',
            'old_price' => 123456,
            'new_price' => 250000,
        ]);
        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $variant->id,
            'currency' => 'JPY',
            'old_price' => 1500,
            'new_price' => 2000,
        ]);
    }

    public function test_validation_rejects_invalid_currency_prices_compare_prices_and_unknown_currencies(): void
    {
        $admin = $this->customer(admin: true);

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'BAD-JPY',
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => 1,
                'is_active' => true,
                'prices' => ['JPY' => ['price' => '12.5', 'compare_at_price' => '']],
            ]]))
            ->assertSessionHasErrors('variants.0.prices.JPY.price');

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'BAD-VND',
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => 1,
                'is_active' => true,
                'prices' => ['VND' => ['price' => '12.5', 'compare_at_price' => '']],
            ]]))
            ->assertSessionHasErrors('variants.0.prices.VND.price');

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'BAD-COMPARE',
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => 1,
                'is_active' => true,
                'prices' => ['VND' => ['price' => '100000', 'compare_at_price' => '100000']],
            ]]))
            ->assertSessionHasErrors([
                'variants.0.prices.VND.compare_at_price' => __('ecommerce.errors.compare_price'),
            ]);

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'MISSING-PRICE',
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => 1,
                'is_active' => true,
                'prices' => ['VND' => ['price' => '', 'compare_at_price' => '200000']],
            ]]))
            ->assertSessionHasErrors([
                'variants.0.prices.VND.compare_at_price' => __('ecommerce.errors.price_compare_currency', ['currency' => 'VND']),
            ]);

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'UNKNOWN-CURRENCY',
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => 1,
                'is_active' => true,
                'prices' => ['GBP' => ['price' => '10.00', 'compare_at_price' => '']],
            ]]))
            ->assertSessionHasErrors([
                'variants.0.prices' => __('ecommerce.errors.currency_invalid'),
            ]);

        $this->assertSame(0, Product::query()->count());
    }

    public function test_base_price_validation_uses_zero_decimal_base_currency(): void
    {
        Setting::set('ecommerce_base_currency', 'JPY');
        $admin = $this->customer(admin: true);

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'JPY-BASE-BAD',
                'price' => '10.5',
                'compare_at_price' => '',
                'stock' => 1,
                'is_active' => true,
            ]]))
            ->assertSessionHasErrors('variants.0.price');

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'JPY-BASE-GOOD',
                'price' => '1000',
                'compare_at_price' => '2000',
                'stock' => 1,
                'is_active' => true,
            ]]))
            ->assertSessionHasNoErrors();

        $variant = Variant::query()->where('sku', 'JPY-BASE-GOOD')->sole();
        $this->assertSame(1000, $variant->price);
        $this->assertSame(2000, $variant->compare_at_price);
    }

    public function test_price_history_records_currency_and_form_displays_formatted_values(): void
    {
        $admin = $this->customer(admin: true);

        $this->actingAs($admin, 'web')
            ->post(route('admin.ecommerce.products.store'), $this->productPayload([[
                'values' => ['39'],
                'sku' => 'HIST-1',
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => 5,
                'is_active' => true,
                'prices' => [
                    'VND' => ['price' => '250000', 'compare_at_price' => ''],
                    'JPY' => ['price' => '1500', 'compare_at_price' => ''],
                ],
            ]]))
            ->assertSessionHasNoErrors();

        $product = Product::query()->with('variants')->sole();
        $variant = $product->variants->sole();

        $this->actingAs($admin, 'web')
            ->put(route('admin.ecommerce.products.update', $product), $this->productPayload([[
                'id' => $variant->id,
                'values' => ['39'],
                'sku' => 'HIST-1',
                'price' => '12.00',
                'compare_at_price' => '',
                'stock' => 5,
                'original_stock' => 5,
                'is_active' => true,
                'prices' => [
                    'VND' => ['price' => '300000', 'compare_at_price' => ''],
                    'JPY' => ['price' => '', 'compare_at_price' => ''],
                ],
            ]]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $variant->id,
            'currency' => 'USD',
            'old_price' => 1000,
            'new_price' => 1200,
        ]);
        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $variant->id,
            'currency' => 'VND',
            'old_price' => 250000,
            'new_price' => 300000,
        ]);
        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $variant->id,
            'currency' => 'JPY',
            'old_price' => 1500,
            'new_price' => 1800,
        ]);

        $this->actingAs($admin, 'web')
            ->get(route('admin.ecommerce.products.edit', $product))
            ->assertOk()
            ->assertSee(__('ecommerce.fields.currency'))
            ->assertSee('VND')
            ->assertSee('JPY')
            ->assertSee(Money::format(250000, 'VND'))
            ->assertSee(Money::format(300000, 'VND'))
            ->assertSee(Money::format(1500, 'JPY'))
            ->assertSee(Money::format(1800, 'JPY'))
            ->assertSee(Money::format(1000, 'USD'))
            ->assertSee(Money::format(1200, 'USD'));
    }

    public function test_price_history_service_defaults_to_base_currency_and_allows_null_old_price(): void
    {
        $variant = $this->makeVariant();

        $service = app(PriceHistoryService::class);
        $default = $service->record($variant, 1000, 1100, 'admin-1');
        $nullOld = $service->record($variant, null, 5000, null, 'vnd');

        $this->assertSame('USD', $default->currency);
        $this->assertSame('VND', $nullOld->currency);
        $this->assertNull($nullOld->old_price);
        $this->assertSame(2, ProductPriceHistory::query()->where('variant_id', $variant->id)->count());
    }

    public function test_csv_export_and_import_handle_currency_columns_and_legacy_csv(): void
    {
        $product = Product::query()->create(['status' => Product::STATUS_PUBLISHED]);
        $product->translations()->create(['locale' => 'en', 'name' => 'CSV Boot', 'slug' => 'csv-boot']);
        $variant = $product->variants()->create([
            'sku' => 'CSV-1',
            'price' => 1000,
            'compare_at_price' => 1250,
            'stock' => 4,
            'is_active' => true,
        ]);

        VariantPrice::query()->create([
            'variant_id' => $variant->id,
            'currency' => 'VND',
            'price' => 300000,
            'compare_at_price' => 350000,
        ]);

        $service = app(ProductCsvService::class);
        $csv = $service->export(Product::query()->with(['translations', 'variants'])->get());
        $lines = array_values(array_filter(array_map('trim', explode("\n", trim($csv)))));

        $header = str_getcsv($lines[0], ',', '"', '');
        $row = array_combine($header, str_getcsv($lines[1], ',', '"', ''));

        $this->assertSame([
            ...ProductCsvService::COLUMNS,
            'price_JPY', 'compare_at_price_JPY', 'price_VND', 'compare_at_price_VND',
        ], $header);
        $this->assertSame('10.00', $row['price']);
        $this->assertSame('12.50', $row['compare_at_price']);
        $this->assertSame('', $row['price_JPY']);
        $this->assertSame('', $row['compare_at_price_JPY']);
        $this->assertSame('300000', $row['price_VND']);
        $this->assertSame('350000', $row['compare_at_price_VND']);

        $updatedRow = $row;
        $updatedRow['price'] = '15.00';
        $updatedRow['compare_at_price'] = '20.00';
        $updatedRow['price_VND'] = '400000';
        $updatedRow['compare_at_price_VND'] = '450000';
        $updatedRow['price_JPY'] = '2500';
        $updatedRow['compare_at_price_JPY'] = '3000';

        $updateSummary = $service->import($this->csvFromRows($header, [$updatedRow]));
        $this->assertSame(1, $updateSummary['created'] + $updateSummary['updated']);
        $this->assertSame(0, $updateSummary['skipped']);
        $this->assertSame([], $updateSummary['errors']);

        $variant = $variant->fresh()->load('prices');
        $this->assertSame(1500, $variant->price);
        $this->assertSame(2000, $variant->compare_at_price);
        $this->assertSame(400000, $variant->priceFor('VND'));
        $this->assertSame(450000, $variant->compareAtPriceFor('VND'));
        $this->assertSame(2500, $variant->priceFor('JPY'));
        $this->assertSame(3000, $variant->compareAtPriceFor('JPY'));
        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $variant->id,
            'currency' => 'USD',
            'old_price' => 1000,
            'new_price' => 1500,
        ]);
        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $variant->id,
            'currency' => 'VND',
            'old_price' => 300000,
            'new_price' => 400000,
        ]);
        $this->assertDatabaseHas('ecommerce_product_price_history', [
            'variant_id' => $variant->id,
            'currency' => 'JPY',
            'old_price' => 1500,
            'new_price' => 2500,
        ]);

        $blankRow = $updatedRow;
        $blankRow['price_VND'] = '';
        $blankRow['compare_at_price_VND'] = '';

        $blankSummary = $service->import($this->csvFromRows($header, [$blankRow]));
        $this->assertSame(1, $blankSummary['updated']);
        $this->assertSame([], $blankSummary['errors']);

        $this->assertNull(VariantPrice::query()->where('variant_id', $variant->id)->where('currency', 'VND')->first());
        $variant = $variant->fresh()->load('prices');
        $this->assertSame(375000, $variant->priceFor('VND'));
        $this->assertSame(2500, $variant->priceFor('JPY'));

        $legacyHeader = ProductCsvService::COLUMNS;
        $legacyRow = [
            'product_id' => $product->id,
            'status' => 'published',
            'name' => 'CSV Boot',
            'slug' => 'csv-boot',
            'brand' => '',
            'sku' => 'CSV-1',
            'price' => '12.00',
            'compare_at_price' => '',
            'stock' => '7',
            'is_active' => '1',
        ];

        $legacySummary = $service->import($this->csvFromRows($legacyHeader, [$legacyRow]));
        $this->assertSame(1, $legacySummary['updated']);
        $this->assertSame([], $legacySummary['errors']);

        $variant = $variant->fresh()->load('prices');
        $this->assertSame(1200, $variant->price);
        $this->assertSame(7, $variant->stock);
        $this->assertSame(2500, $variant->priceFor('JPY'));

        $malformedHeader = [
            ...ProductCsvService::COLUMNS,
            'price_JPY', 'compare_at_price_JPY', 'price_VND', 'compare_at_price_VND',
        ];
        $malformedSummary = $service->import($this->csvFromRows($malformedHeader, [[
            'product_id' => '',
            'status' => 'published',
            'name' => 'Bad Currency Boot',
            'slug' => 'bad-currency-boot',
            'brand' => '',
            'sku' => 'BAD-CURRENCY',
            'price' => '10.00',
            'compare_at_price' => '',
            'stock' => '1',
            'is_active' => '1',
            'price_JPY' => '12.5',
            'compare_at_price_JPY' => '',
            'price_VND' => '',
            'compare_at_price_VND' => '',
        ]]));

        $this->assertSame(1, $malformedSummary['skipped']);
        $this->assertCount(1, $malformedSummary['errors']);
        $this->assertNull(Variant::query()->where('sku', 'BAD-CURRENCY')->first());
    }

    public function test_csv_import_rejects_inactive_unsupported_and_base_currency_columns(): void
    {
        $this->currency('EUR', '1', false);
        $service = app(ProductCsvService::class);

        $cases = [
            'price_EUR' => ['EUR', 'inactive'],
            'compare_at_price_EUR' => ['EUR', 'inactive'],
            'price_XYZ' => ['XYZ', 'unsupported'],
            'compare_at_price_XYZ' => ['XYZ', 'unsupported'],
            'price_USD' => ['USD', 'base'],
            'compare_at_price_USD' => ['USD', 'base'],
        ];

        foreach ($cases as $column => [$currencyCode]) {
            $sku = 'REJECT-'.strtoupper(str_replace('_', '-', $column));
            $header = [...ProductCsvService::COLUMNS, $column];
            $row = [
                'product_id' => '',
                'status' => 'published',
                'name' => 'Rejected Currency',
                'slug' => strtolower($sku),
                'brand' => '',
                'sku' => $sku,
                'price' => '10.00',
                'compare_at_price' => '',
                'stock' => '1',
                'is_active' => '1',
                $column => '12.00',
            ];

            $summary = $service->import($this->csvFromRows($header, [$row]));

            $this->assertSame(0, $summary['created'], $column);
            $this->assertSame(1, $summary['skipped'], $column);
            $this->assertCount(1, $summary['errors'], $column);
            $this->assertStringContainsString($currencyCode, $summary['errors'][0], $column);
            $this->assertNull(Variant::query()->where('sku', $sku)->first(), $column);
        }
    }

    public function test_csv_import_rejects_base_compare_at_price_not_higher_than_price(): void
    {
        $service = app(ProductCsvService::class);
        $header = ProductCsvService::COLUMNS;

        foreach ([['EQUAL', '10.00', '10.00'], ['LOWER', '10.00', '9.99']] as [$suffix, $price, $compare]) {
            $sku = 'BAD-COMPARE-'.$suffix;
            $row = [
                'product_id' => '',
                'status' => 'published',
                'name' => 'Bad Compare',
                'slug' => strtolower($sku),
                'brand' => '',
                'sku' => $sku,
                'price' => $price,
                'compare_at_price' => $compare,
                'stock' => '1',
                'is_active' => '1',
            ];

            $summary = $service->import($this->csvFromRows($header, [$row]));

            $this->assertSame(0, $summary['created']);
            $this->assertSame(1, $summary['skipped']);
            $this->assertCount(1, $summary['errors']);
            $this->assertStringContainsString(__('ecommerce.errors.compare_price'), $summary['errors'][0]);
            $this->assertNull(Variant::query()->where('sku', $sku)->first());
        }
    }

    private function currency(string $code, ?string $rate, bool $active = true): void
    {
        DB::table('ecommerce_currencies')->insert([
            'code' => $code,
            'rate' => $rate,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeVariant(int $price = 1000): Variant
    {
        $product = Product::query()->create(['status' => Product::STATUS_PUBLISHED]);
        $product->translations()->create(['locale' => 'en', 'name' => 'Currency Boot', 'slug' => 'currency-boot-'.$product->id]);

        return $product->variants()->create(['sku' => 'BASE-'.$product->id, 'price' => $price, 'stock' => 5, 'is_active' => true]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     * @param  array<int, array<string, mixed>>  $options
     * @return array<string, mixed>
     */
    private function productPayload(array $variants, ?array $options = null): array
    {
        return [
            'status' => 'published',
            'translations' => [['locale' => 'en', 'name' => 'Multi Boot', 'slug' => '']],
            'matrix' => json_encode([
                'options' => $options ?? [['name' => 'Size', 'values' => ['39']]],
                'variants' => $variants,
            ]),
        ];
    }

    /**
     * @param  list<string>  $header
     * @param  list<array<string, mixed>>  $rows
     */
    private function csvFromRows(array $header, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $header, ',', '"', '');

        foreach ($rows as $row) {
            $ordered = [];

            foreach ($header as $column) {
                $ordered[] = $row[$column] ?? '';
            }

            fputcsv($handle, $ordered, ',', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
