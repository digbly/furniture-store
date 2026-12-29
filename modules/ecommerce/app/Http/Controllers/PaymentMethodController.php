<?php

namespace Modules\Ecommerce\Http\Controllers;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Enums\OrderStatus;
use Modules\Ecommerce\Enums\PaymentStatus;
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Http\Requests\PaymentMethodRequest;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Payments\PaymentManager;

class PaymentMethodController extends Controller
{
    use AuthorizesAdmin, SyncsTranslations;

    public function __construct(
        protected PaymentManager $payments
    ) {}

    public function index(Request $request): View
    {
        return view('ecommerce::payment-methods.index', [
            'title' => __('ecommerce.payment_methods.title'),
            'methods' => PaymentMethod::query()->with('translations')->orderBy('position')->orderBy('created_at')->paginate(20),
            'payments' => $this->payments,
            'abilities' => [
                'create' => $this->allows($request, Permission::PaymentMethodsCreate->value),
                'update' => $this->allows($request, Permission::PaymentMethodsUpdate->value),
                'delete' => $this->allows($request, Permission::PaymentMethodsDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new PaymentMethod(['driver' => 'cod', 'is_active' => true]));
    }

    public function edit(PaymentMethod $method): View
    {
        return $this->form($method->load('translations'));
    }

    public function store(PaymentMethodRequest $request): RedirectResponse
    {
        return $this->save(new PaymentMethod, $request, 'created');
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $method): RedirectResponse
    {
        return $this->save($method, $request, 'updated');
    }

    public function destroy(PaymentMethod $method): RedirectResponse
    {
        // Its credentials are still needed to confirm or close these payments.
        $inUse = $method->orders()
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query
                    ->where('payment_status', PaymentStatus::Unpaid->value)
                    ->where('status', '!=', OrderStatus::Cancelled->value))
                ->orWhereHas('payments', fn ($query) => $query->where('status', 'pending')->where('created_at', '>', now()->subDay())))
            ->exists();

        if ($inUse) {
            return back()->with('error', __('ecommerce.errors.payment_method_in_use'));
        }

        $method->delete();

        return back()->with('success', __('ecommerce.notices.deleted'));
    }

    protected function form(PaymentMethod $method): View
    {
        $gateways = $this->payments->all();

        return view('ecommerce::payment-methods.form', [
            'title' => __('ecommerce.payment_methods.'.($method->exists ? 'edit' : 'create')),
            'method' => $method,
            // Only a new method can still choose its type.
            'gateways' => $method->exists ? array_intersect_key($gateways, [$method->driver => true]) : $gateways,
            'locales' => Language::formLocales(),
        ]);
    }

    protected function save(PaymentMethod $method, PaymentMethodRequest $request, string $notice): RedirectResponse
    {
        DB::transaction(function () use ($method, $request): void {
            $method->fill($request->attributesForModel($method->exists ? $method : null))->save();

            $this->syncTranslations($method, $request->validated('translations'));
        });

        // Back to the form, where the webhook URL of the method is shown.
        return redirect()
            ->route('admin.ecommerce.payment-methods.edit', $method)
            ->with('success', __('ecommerce.notices.'.$notice));
    }
}
