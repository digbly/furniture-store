<?php

namespace Modules\Ecommerce\Providers;

use Digbly\Core\Facades\AdminTranslation;
use Digbly\Core\Facades\Menu;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Support\MenuRepository;
use Digbly\Core\Support\PermissionRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Modules\Ecommerce\Console\CancelExpiredOrders;
use Modules\Ecommerce\Console\PublishScheduledProducts;
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Payments\Gateways\BankTransfer;
use Modules\Ecommerce\Payments\Gateways\CashOnDelivery;
use Modules\Ecommerce\Payments\Gateways\PayPal;
use Modules\Ecommerce\Payments\Gateways\Stripe;
use Modules\Ecommerce\Payments\PaymentManager;
use Nwidart\Modules\Support\ModuleServiceProvider;

class EcommerceServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Ecommerce';

    protected string $nameLower = 'ecommerce';

    /** @var list<string> */
    protected array $commands = [CancelExpiredOrders::class, PublishScheduledProducts::class];

    /** @var list<class-string> */
    protected array $providers = [RouteServiceProvider::class];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(PaymentManager::class, function () {
            $manager = new PaymentManager;

            foreach ([CashOnDelivery::class, BankTransfer::class, Stripe::class, PayPal::class] as $gateway) {
                $manager->register($this->app->make($gateway));
            }

            return $manager;
        });
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(PermissionRegistry::class)->register(Permission::values());

        AdminTranslation::make('ecommerce', fn (): array => [
            'path' => module_path($this->name, 'resources/lang'),
        ]);

        $this->registerSettings();

        // A failed save must not copy payment secrets into the session.
        $handler = $this->app->make(ExceptionHandler::class);

        if (method_exists($handler, 'dontFlash')) {
            $handler->dontFlash(['config.secret', 'config.webhook_secret']);
        }

        $this->registerNavigation();
    }

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command(CancelExpiredOrders::class)->hourly()->withoutOverlapping();
        $schedule->command(PublishScheduledProducts::class)->everyFiveMinutes()->withoutOverlapping();
    }

    protected function registerSettings(): void
    {
        Setting::make('ecommerce_unpaid_expiry_hours')
            ->default((string) CancelExpiredOrders::MIN_HOURS)
            ->disableShowApi()
            ->add();

        Setting::make('ecommerce_offline_expiry_hours')
            ->default('0')
            ->disableShowApi()
            ->add();

        Setting::make('ecommerce_base_currency')
            ->default(strtoupper((string) config('ecommerce.currency', 'USD')))
            ->disableShowApi()
            ->add();
    }

    protected function registerNavigation(): void
    {
        $position = MenuRepository::POSITION_ADMIN;

        Menu::make('ecommerce', fn () => [
            'label' => __('ecommerce.nav.shop'),
            'icon' => 'layout-grid',
            'position' => $position,
            'priority' => 25,
        ]);

        $items = [
            'orders' => ['file-text', Permission::OrdersView],
            'products' => ['layers', Permission::ProductsView],
            'categories' => ['folder-tree', Permission::CategoriesView],
            'coupons' => ['copy', Permission::CouponsView],
            'payment-methods' => ['key-round', Permission::PaymentMethodsView],
            'shipping-zones' => ['truck', Permission::ShippingView],
            'tax-rates' => ['receipt', Permission::TaxView],
            'reviews' => ['star', Permission::ReviewsView],
            'reports' => ['bar-chart-3', Permission::ReportsView],
            'settings' => ['settings', Permission::SettingsUpdate],
        ];

        $priority = 0;

        foreach ($items as $key => [$icon, $permission]) {
            $priority += 10;

            Menu::make("ecommerce-{$key}", fn () => [
                'label' => __("ecommerce.nav.{$key}"),
                'to' => "/ecommerce/{$key}",
                'icon' => $icon,
                'permission' => $permission->value,
                'parent' => 'ecommerce',
                'position' => $position,
                'priority' => $priority,
            ]);
        }
    }
}
