<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Points the module loader at this package so the standalone workbench boots
 * the Ecommerce module like a host application would.
 */
class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The module lives in this package, one directory below its parent.
        $this->app['config']->set('modules.paths.modules', dirname(__DIR__, 4));
        $this->app['config']->set('modules.activator', 'testing');
    }
}
