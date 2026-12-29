<?php

namespace Modules\Ecommerce\Http\Controllers;

use Digbly\Core\Facades\Setting;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Console\CancelExpiredOrders;
use Modules\Ecommerce\Http\Requests\SettingsRequest;
use Modules\Ecommerce\Support\Currency;
use Throwable;

class SettingsController extends Controller
{
    public function edit(): View
    {
        $currencyRows = collect();

        try {
            $currencyRows = DB::table('ecommerce_currencies')->get()->keyBy('code');
        } catch (Throwable) {
            // The settings screen must render even before the currency table exists.
        }

        return view('ecommerce::settings.edit', [
            'title' => __('ecommerce.settings.title'),
            'expiryHours' => Setting::integer('ecommerce_unpaid_expiry_hours', CancelExpiredOrders::MIN_HOURS),
            'offlineExpiryHours' => Setting::integer('ecommerce_offline_expiry_hours', 0),
            'baseCurrency' => Currency::base(),
            'supportedCurrencies' => Currency::supported(),
            'currencyRows' => $currencyRows,
            'baseLocked' => $this->baseCurrencyLocked(),
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $currentBase = Currency::base();
        $baseInput = $request->validated('ecommerce_base_currency');
        $base = is_string($baseInput) && $baseInput !== '' ? strtoupper($baseInput) : $currentBase;
        $baseChanged = $base !== $currentBase;
        $currenciesSubmitted = $request->exists('currencies');
        $currencies = $request->input('currencies');
        $currencies = is_array($currencies) ? $currencies : [];

        DB::transaction(function () use ($request, $base, $baseChanged, $currenciesSubmitted, $currencies): void {
            Setting::set('ecommerce_unpaid_expiry_hours', (string) $request->validated('ecommerce_unpaid_expiry_hours'));
            Setting::set('ecommerce_offline_expiry_hours', (string) ($request->validated('ecommerce_offline_expiry_hours') ?? 0));
            Setting::set('ecommerce_base_currency', $base);

            if ($baseChanged) {
                // Existing rates were relative to the previous base currency and
                // cannot be reinterpreted under the new one.
                DB::table('ecommerce_currencies')->delete();
            } elseif ($currenciesSubmitted) {
                $now = now();
                $rows = [];

                foreach (array_keys(Currency::supported()) as $code) {
                    $code = strtoupper((string) $code);

                    if ($code === $base) {
                        continue;
                    }

                    $input = $currencies[$code] ?? [];
                    $input = is_array($input) ? $input : [];
                    $active = filter_var($input['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
                    $rate = $input['rate'] ?? null;
                    $rate = is_scalar($rate) ? trim((string) $rate) : '';
                    $rate = $rate !== '' && Currency::isValidRate($rate) ? $rate : null;

                    $rows[] = [
                        'code' => $code,
                        'rate' => $rate,
                        'is_active' => $active,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    DB::table('ecommerce_currencies')->upsert($rows, ['code'], ['rate', 'is_active', 'updated_at']);
                }
            }

            // The base currency always behaves as active with an implicit rate of 1.
            DB::table('ecommerce_currencies')->where('code', $base)->delete();
        });

        return back()->with('success', __('ecommerce.notices.updated'));
    }

    private function baseCurrencyLocked(): bool
    {
        foreach (['ecommerce_products', 'ecommerce_coupons', 'ecommerce_shipping_rates', 'ecommerce_orders'] as $table) {
            if (DB::table($table)->exists()) {
                return true;
            }
        }

        return false;
    }
}
