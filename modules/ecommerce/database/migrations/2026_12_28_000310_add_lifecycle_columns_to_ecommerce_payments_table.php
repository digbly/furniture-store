<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ecommerce_payments', function (Blueprint $table) {
            $table->string('currency', 3)->nullable()->after('amount');
            $table->timestamp('paid_at')->nullable()->after('redirect_url');
            $table->timestamp('failed_at')->nullable()->after('paid_at');
            $table->timestamp('expires_at')->nullable()->after('failed_at');
            $table->json('metadata')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('ecommerce_payments', function (Blueprint $table) {
            $table->dropColumn(['currency', 'paid_at', 'failed_at', 'expires_at', 'metadata']);
        });
    }
};
