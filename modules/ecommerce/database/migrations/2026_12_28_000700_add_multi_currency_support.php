<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_currencies', function (Blueprint $table) {
            $table->string('code', 3)->primary();
            $table->decimal('rate', 20, 8)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ecommerce_variant_prices', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('variant_id');
            $table->string('currency', 3);
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('compare_at_price')->nullable();
            $table->timestamps();

            $table->unique(['variant_id', 'currency'], 'ecommerce_variant_price_unique');
            $table->foreign('variant_id')->references('id')->on('ecommerce_variants')->cascadeOnDelete();
        });

        Schema::table('ecommerce_carts', function (Blueprint $table) {
            $column = $table->string('currency', 3)->nullable();

            if (Schema::hasColumn('ecommerce_carts', 'guest_token')) {
                $column->after('guest_token');
            }
        });

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->string('base_currency', 3)->nullable();
            $table->decimal('exchange_rate', 20, 8)->nullable();
            $table->unsignedBigInteger('base_subtotal')->nullable();
            $table->unsignedBigInteger('base_discount')->nullable();
            $table->unsignedBigInteger('base_shipping_total')->nullable();
            $table->unsignedBigInteger('base_tax_total')->nullable();
            $table->unsignedBigInteger('base_total')->nullable();
        });

        $currency = strtoupper(trim((string) config('ecommerce.currency', 'USD')));
        $supported = array_map(
            static fn ($code): string => strtoupper((string) $code),
            array_keys((array) config('ecommerce.currencies', []))
        );

        if ($currency === '' || ! in_array($currency, $supported, true)) {
            $currency = 'USD';
        }

        Schema::table('ecommerce_product_price_history', function (Blueprint $table) use ($currency) {
            $table->string('currency', 3)->default($currency);
        });

        DB::table('ecommerce_orders')
            ->select([
                'id', 'currency', 'subtotal', 'discount', 'shipping_total',
                'tax_total', 'total',
            ])
            ->orderBy('id')
            ->chunk(200, function ($orders): void {
                foreach ($orders as $order) {
                    DB::table('ecommerce_orders')->where('id', $order->id)->update([
                        'base_currency' => $order->currency,
                        'exchange_rate' => 1,
                        'base_subtotal' => $order->subtotal,
                        'base_discount' => $order->discount ?? 0,
                        'base_shipping_total' => $order->shipping_total ?? 0,
                        'base_tax_total' => $order->tax_total ?? 0,
                        'base_total' => $order->total,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('ecommerce_product_price_history', function (Blueprint $table) {
            $table->dropColumn('currency');
        });

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->dropColumn([
                'base_currency', 'exchange_rate', 'base_subtotal', 'base_discount',
                'base_shipping_total', 'base_tax_total', 'base_total',
            ]);
        });

        Schema::table('ecommerce_carts', function (Blueprint $table) {
            $table->dropColumn('currency');
        });

        Schema::dropIfExists('ecommerce_variant_prices');
        Schema::dropIfExists('ecommerce_currencies');
    }
};
