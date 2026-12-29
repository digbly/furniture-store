<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('order_id')->constrained('ecommerce_orders')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->string('from_payment_status', 20)->nullable();
            $table->string('to_payment_status', 20)->nullable();
            $table->text('note')->nullable();
            $table->string('actor_type', 100)->nullable();
            $table->string('actor_id', 36)->nullable();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_order_status_history');
    }
};
