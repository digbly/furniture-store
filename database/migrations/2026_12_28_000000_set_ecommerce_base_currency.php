<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Start the storefront with US dollars as the base currency. Admins can
     * still change it under Shop settings before adding catalogue data.
     */
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $exists = DB::table('settings')->where('code', 'ecommerce_base_currency')->exists();

        if (! $exists) {
            DB::table('settings')->insert([
                'code' => 'ecommerce_base_currency',
                'translatable' => false,
                'value' => 'USD',
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->where('code', 'ecommerce_base_currency')
                ->where('value', 'USD')
                ->delete();
        }
    }
};
