# Ecommerce module

Products with variants, categories, coupons, carts, orders and payments. It ships
the admin screens and backend services; there is no public storefront yet.
Refunds are not automated: mark an order's payment status manually and process
the refund with the payment provider.

## Standalone environment

The package runs without a host application on Orchestra Testbench with an
SQLite database:

```bash
composer install
composer build   # publish assets, recreate the tools database and seed it
composer serve   # http://127.0.0.1:8000/admin/ecommerce/orders
composer test    # PHPUnit with SQLite in memory
```

Sign in with `test@example.com` / `password`. `composer build` deletes all data.
To use another port, copy `workbench/.env.example` to `workbench/.env` and
change `SERVER_PORT`.

The module loader points at the parent directory of this package, so the
checkout directory does not need a fixed name.

## Setup in a host application

```bash
composer require digbly/ecommerce
php artisan migrate
php artisan module:enable Ecommerce
php artisan permission:generate
```

Unpaid online orders are cancelled by `ecommerce:cancel-expired-orders`, which
needs the Laravel scheduler (`php artisan schedule:run` every minute).
Scheduled product publication is handled by the module's scheduled commands;
run the scheduler as above.

For local exploration, `Modules\Ecommerce\Database\Seeders\EcommerceDemoSeeder`
seeds an idempotent demo catalogue (categories, products with variants, coupons
and payment methods). The standalone workbench runs it automatically after
creating the test user. Model factories for products, variants, categories,
coupons, orders and payment methods live in `database/factories` and can be used
directly via `ProductFactory::new()->create()` etc. (the models do not use the
`HasFactory` trait).

## Backend services

The module keeps its business logic in service and action classes under
`app/Services` and `app/Actions`, with admin controllers as thin adapters. The
main domains are:

- **Catalog**: products, translations and localized options, variants, categories,
  scheduled publishing, bulk updates and CSV handling.
- **Cart and checkout**: authenticated and guest carts, coupons and discounts,
  order placement, order history, invoices and exports.
- **Payments**: payment methods and gateways, payment lifecycle and webhooks,
  order status transitions, and email notifications at key order events.
- **Inventory, shipping and tax**: stock handling and adjustments, shipping
  options/rates and tax calculation used during checkout.
- **Reviews and reporting**: product reviews and dashboard reports.

The services are framework-native Laravel classes; exceptions for business rule
failures extend `CommerceException`. Refund handling remains manual.

## Payment methods

Create them under **Shop → Payment methods**: cash on delivery, bank transfer
(the account details are the instructions), Stripe or PayPal, any number of
each. Credentials are encrypted with `APP_KEY`, so changing that key means
entering them again.

Save an online method to see its webhook URL, register it at the provider, then
enter the secret the provider gives you.

| Gateway | Events |
| --- | --- |
| Stripe | `checkout.session.completed`, `checkout.session.expired`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed` |
| PayPal | `CHECKOUT.ORDER.APPROVED`, `PAYMENT.CAPTURE.COMPLETED` |

## Building a storefront

```php
$cart = app(\Modules\Ecommerce\Services\CartService::class);
$cart->add($user, $variantId, 2);
$cart->applyCoupon($user, 'SAVE10');
$method = app(\Modules\Ecommerce\Payments\PaymentManager::class)->available()->first();
$order = $cart->checkout($user, $method->id, ['customer_name' => '…', 'customer_email' => '…']);

$intent = app(\Modules\Ecommerce\Payments\PaymentManager::class)->pay($order, $returnUrl, $cancelUrl);
// $intent->redirectUrl or $intent->instructions
```

Show options with `$product->localizedOptions()` and a variant with `$variant->label()`.
The `value` of an option never changes with the language.

## Multi-currency

Prices are stored as integer minor units of the shop's base currency
(`ecommerce_base_currency`, USD by default). Configure currencies and manual
exchange rates under **Shop → Settings**: rates are entered as **1 base = X
foreign**. The base currency can only be changed while there is no catalogue or
sales data. Supported currencies are USD, EUR, GBP, JPY, AUD, CAD, CNY, KRW,
SGD, THB, IDR, MYR, PHP, INR and VND; JPY, KRW and VND have zero decimals.

Pricing is hybrid: a variant uses an explicit price from
`ecommerce_variant_prices` for the selected currency when present, otherwise
it converts the base price using the configured rate. Fixed coupons and
shipping rates are stored in the base currency and converted at checkout.
Select the cart currency with `$cart->setCurrency($user, 'VND')` (or
`setCurrencyGuest()`), then use the usual cart/checkout services. Orders
snapshot their currency, exchange rate and base-currency totals, so later rate
changes do not affect placed orders. Reports are shown in the base currency
using those snapshots. Payment methods are filtered by the currencies their
gateway supports.

Cancelling an order or marking it paid expires its open Stripe session.

Business rule failures throw `CommerceException` with a translated message.
Register another payment type with `PaymentManager::register()`.

## Tooling

```bash
composer validate --no-check-publish  # validate composer.json
composer lint                          # Pint --test, if vendor/bin/pint is installed
composer format                        # Pint fix, if installed
composer analyse                       # PHPStan/Larastan, if vendor/bin/phpstan is installed
composer test                          # full PHPUnit suite
```

Configuration for optional static analysis and formatting is committed at the
repository root (`phpstan.neon.dist`, `pint.json`, `.editorconfig`). The
`lint`, `format` and `analyse` scripts exit successfully with a skip message
when the tools are not installed; CI runs them conditionally for the same reason.
To run them locally, add the dev dependencies yourself, for example:

```bash
composer require --dev larastan/larastan laravel/pint
```
