<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 50);
            $table->string('external_id', 190);
            $table->string('event_type', 100)->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('received');
            $table->unsignedInteger('attempts')->default(1);
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_payment_events');
    }
};
