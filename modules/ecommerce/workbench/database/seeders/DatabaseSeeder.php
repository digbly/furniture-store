<?php

namespace Workbench\Database\Seeders;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Modules\Ecommerce\Database\Seeders\EcommerceDemoSeeder;

/**
 * Data needed to sign in to the standalone environment.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('permission:generate');

        if (! User::withTrashed()->where('email', 'test@example.com')->exists()) {
            Artisan::call('make:user', [
                '--name' => 'Test User',
                '--email' => 'test@example.com',
                '--password' => 'password',
                '--super-admin' => true,
            ]);
        }

        $this->call(EcommerceDemoSeeder::class);
    }
}
