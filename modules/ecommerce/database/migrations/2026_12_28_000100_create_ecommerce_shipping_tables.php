<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_shipping_zones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->json('countries')->nullable();
            $table->json('regions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('ecommerce_shipping_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('zone_id')->constrained('ecommerce_shipping_zones')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('flat');
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedBigInteger('min_subtotal')->nullable();
            $table->unsignedBigInteger('max_subtotal')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->uuid('shipping_zone_id')->nullable();
            $table->uuid('shipping_rate_id')->nullable();
            $table->string('shipping_method', 100)->nullable();
            $table->unsignedBigInteger('shipping_total')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_zone_id', 'shipping_rate_id', 'shipping_method', 'shipping_total']);
        });

        Schema::dropIfExists('ecommerce_shipping_rates');
        Schema::dropIfExists('ecommerce_shipping_zones');
    }
};
