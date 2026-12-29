<?php

namespace Modules\Ecommerce\Tests\Feature;

use Digbly\Core\Contracts\Setting;
use Digbly\Core\Models\Language;
use Illuminate\Testing\TestResponse;
use Modules\Ecommerce\Models\Product;

class OptionTranslationTest extends TestCase
{
    public function test_translated_labels_are_saved_and_fall_back_to_the_value(): void
    {
        $this->save(['Grey', '8.5'], ['vi' => ['name' => 'Màu', 'values' => ['Xám', '']]])->assertSessionHasNoErrors();

        $product = Product::query()->with('variants.product')->sole();
        $variant = $product->variants->first();

        $this->assertSame('Grey', $variant->label('en'));
        $this->assertSame('Xám', $variant->label('vi'));
        $this->assertSame('8.5', $product->variants->last()->label('vi'));
        $this->assertSame(['Màu', 'Color'], [$product->localizedOptions('vi')[0]['label'], $product->localizedOptions('en')[0]['label']]);
        // The identifier stored on the variant does not change with the language.
        $this->assertSame(['Color' => 'Grey'], $variant->options);
    }

    public function test_labels_follow_the_language_the_admin_switched_to(): void
    {
        $this->save(['Grey'], ['vi' => ['name' => 'Màu', 'values' => ['Xám']]]);

        // The admin language middleware changes the translator only.
        app('translator')->setLocale('vi');

        $this->assertSame('Xám', Product::query()->sole()->variants->first()->label());
    }

    public function test_two_values_cannot_share_a_label(): void
    {
        $this->save(['Grey', 'Blue'], ['vi' => ['name' => '', 'values' => ['Xám', 'xám']]])->assertSessionHasErrors('options.0');
        $this->save(['Grey', 'Blue'], ['vi' => ['name' => '', 'values' => ['Blue', '']]])->assertSessionHasErrors('options.0');
    }

    public function test_the_form_renders_translation_inputs_for_every_language(): void
    {
        app(Setting::class)->set('multiple_language', 'session');
        Language::query()->firstOrCreate(['code' => 'en'], ['name' => 'English']);
        Language::query()->firstOrCreate(['code' => 'vi'], ['name' => 'Vietnamese']);

        $this->actingAs($this->customer(admin: true), 'web')
            ->get(route('admin.ecommerce.products.create'))
            ->assertOk()
            ->assertSee('option.translations', false);
    }

    /**
     * @param  list<string>  $values
     * @param  array<string, mixed>  $translations
     */
    private function save(array $values, array $translations): TestResponse
    {
        return $this->actingAs($this->customer(admin: true), 'web')->post(route('admin.ecommerce.products.store'), [
            'status' => 'published',
            'translations' => [['locale' => 'en', 'name' => 'Boot', 'slug' => '']],
            'matrix' => json_encode([
                'options' => [['name' => 'Color', 'values' => $values, 'translations' => $translations]],
                'variants' => array_map(fn (string $value) => ['values' => [$value], 'price' => '10', 'stock' => 1, 'is_active' => true], $values),
            ]),
        ]);
    }
}
