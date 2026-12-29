<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('driver', 50);
            $table->text('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('ecommerce_payment_method_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('payment_method_id');
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->text('instructions')->nullable();
            $table->timestamps();

            $table->unique(['payment_method_id', 'locale'], 'ecommerce_payment_method_locale_unique');
            $table->foreign('payment_method_id', 'ecommerce_payment_method_translation_foreign')
                ->references('id')->on('ecommerce_payment_methods')->cascadeOnDelete();
        });

        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->foreignUuid('payment_method_id')->nullable()->after('payment_status')
                ->constrained('ecommerce_payment_methods')->nullOnDelete();
            $table->string('payment_method_name')->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_method_id');
            $table->dropColumn('payment_method_name');
        });
        Schema::dropIfExists('ecommerce_payment_method_translations');
        Schema::dropIfExists('ecommerce_payment_methods');
    }
};
