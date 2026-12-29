<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->string('shipping_country', 2)->nullable();
            $table->string('shipping_region', 100)->nullable();
            $table->string('shipping_city', 100)->nullable();
            $table->string('shipping_postcode', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_country', 'shipping_region', 'shipping_city', 'shipping_postcode']);
        });
    }
};
