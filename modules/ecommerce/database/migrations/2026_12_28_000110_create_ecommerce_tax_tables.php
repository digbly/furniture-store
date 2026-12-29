<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_tax_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('country', 2)->nullable();
            $table->string('region', 100)->nullable();
            $table->unsignedInteger('rate_basis_points')->default(0);
            $table->boolean('is_inclusive')->default(false);
            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ecommerce_order_tax_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->constrained('ecommerce_orders')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('rate_basis_points');
            $table->unsignedBigInteger('taxable_amount');
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('tax_total')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->dropColumn('tax_total');
        });

        Schema::dropIfExists('ecommerce_order_tax_lines');
        Schema::dropIfExists('ecommerce_tax_rates');
    }
};
