<?php

namespace Modules\Ecommerce\Tests;

use Astrotomic\Translatable\TranslatableServiceProvider;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Modules\ModulesServiceProvider;
use Digbly\Core\Providers\CoreServiceProvider;
use Digbly\Core\Support\SettingsRegistry;
use Digbly\Core\Support\ThemeSettingsRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\PassportServiceProvider;
use Laravel\Socialite\SocialiteServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Spatie\Sitemap\SitemapServiceProvider;
use Spatie\TranslationLoader\TranslationServiceProvider;

abstract class TestCase extends Testbench
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        SettingsRegistry::flush();
        ThemeSettingsRegistry::flush();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        SettingsRegistry::flush();
        ThemeSettingsRegistry::flush();
    }

    protected function getPackageProviders($app): array
    {
        return [
            PassportServiceProvider::class,
            SocialiteServiceProvider::class,
            TranslatableServiceProvider::class,
            PermissionServiceProvider::class,
            MediaLibraryServiceProvider::class,
            SitemapServiceProvider::class,
            TranslationServiceProvider::class,
            ActivitylogServiceProvider::class,
            CoreServiceProvider::class,
            ModulesServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('translatable.locales', ['en', 'vi']);
        $app['config']->set('modules.activator', 'testing');
        // The module lives in this package, one directory below its parent.
        $app['config']->set('modules.paths.modules', dirname(__DIR__, 2));
    }
}
