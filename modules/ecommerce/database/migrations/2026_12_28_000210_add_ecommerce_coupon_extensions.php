<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_coupons', function (Blueprint $table) {
            $table->boolean('free_shipping')->default(false)->after('is_active');
            $table->boolean('auto_apply')->default(false)->after('free_shipping');
            $table->boolean('stackable')->default(true)->after('auto_apply');
        });

        Schema::create('ecommerce_coupon_product', function (Blueprint $table) {
            $table->uuid('coupon_id');
            $table->uuid('product_id');

            $table->primary(['coupon_id', 'product_id']);
            $table->foreign('coupon_id')->references('id')->on('ecommerce_coupons')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('ecommerce_products')->cascadeOnDelete();
        });

        Schema::create('ecommerce_coupon_category', function (Blueprint $table) {
            $table->uuid('coupon_id');
            $table->uuid('category_id');

            $table->primary(['coupon_id', 'category_id']);
            $table->foreign('coupon_id')->references('id')->on('ecommerce_coupons')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('ecommerce_categories')->cascadeOnDelete();
        });

        Schema::create('ecommerce_coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('coupon_id')->constrained('ecommerce_coupons')->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('order_id')->nullable()->constrained('ecommerce_orders')->nullOnDelete();
            $table->unsignedBigInteger('discount')->default(0);
            $table->timestamps();

            $table->index(['coupon_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_coupon_usages');
        Schema::dropIfExists('ecommerce_coupon_category');
        Schema::dropIfExists('ecommerce_coupon_product');

        Schema::table('ecommerce_coupons', function (Blueprint $table) {
            $table->dropColumn(['free_shipping', 'auto_apply', 'stackable']);
        });
    }
};
