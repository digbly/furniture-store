<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('parent_id')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('ecommerce_categories')->nullOnDelete();
        });

        Schema::create('ecommerce_category_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('category_id');
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->string('slug', 190);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['category_id', 'locale'], 'ecommerce_category_locale_unique');
            $table->unique(['locale', 'slug'], 'ecommerce_category_slug_unique');
            $table->foreign('category_id')->references('id')->on('ecommerce_categories')->cascadeOnDelete();
        });

        Schema::create('ecommerce_products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('status', 20)->default('draft')->index();
            $table->string('brand')->nullable();
            $table->json('options')->nullable();
            $table->json('images')->nullable();
            $table->timestamps();
        });

        Schema::create('ecommerce_product_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('product_id');
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->string('slug', 190);
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'locale'], 'ecommerce_product_locale_unique');
            $table->unique(['locale', 'slug'], 'ecommerce_product_slug_unique');
            $table->foreign('product_id')->references('id')->on('ecommerce_products')->cascadeOnDelete();
        });

        Schema::create('ecommerce_category_product', function (Blueprint $table) {
            $table->uuid('product_id');
            $table->uuid('category_id');

            $table->primary(['product_id', 'category_id']);
            $table->foreign('product_id')->references('id')->on('ecommerce_products')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('ecommerce_categories')->cascadeOnDelete();
        });

        Schema::create('ecommerce_variants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('product_id');
            $table->string('sku', 100)->nullable()->unique();
            $table->json('options')->nullable();
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('compare_at_price')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('ecommerce_products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_variants');
        Schema::dropIfExists('ecommerce_category_product');
        Schema::dropIfExists('ecommerce_product_translations');
        Schema::dropIfExists('ecommerce_products');
        Schema::dropIfExists('ecommerce_category_translations');
        Schema::dropIfExists('ecommerce_categories');
    }
};
