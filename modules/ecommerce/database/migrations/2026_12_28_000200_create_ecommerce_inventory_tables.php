<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_variants', function (Blueprint $table) {
            $table->boolean('allow_backorder')->default(false)->after('stock');
            $table->unsignedInteger('low_stock_threshold')->nullable()->after('allow_backorder');
        });

        Schema::create('ecommerce_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('variant_id')->constrained('ecommerce_variants')->cascadeOnDelete();
            $table->string('type', 20)->index();
            $table->integer('quantity');
            $table->string('reference_type')->nullable();
            $table->string('reference_id')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['variant_id', 'id']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('ecommerce_stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('variant_id')->constrained('ecommerce_variants')->cascadeOnDelete();
            $table->string('holder_type')->nullable();
            $table->string('holder_id')->nullable();
            $table->unsignedInteger('quantity');
            $table->timestamp('expires_at');
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['variant_id', 'expires_at']);
            $table->index(['holder_type', 'holder_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_stock_reservations');
        Schema::dropIfExists('ecommerce_stock_movements');

        Schema::table('ecommerce_variants', function (Blueprint $table) {
            $table->dropColumn(['allow_backorder', 'low_stock_threshold']);
        });
    }
};
