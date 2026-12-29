<?php

namespace Modules\Ecommerce\Http\Controllers;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Http\Requests\TaxRateRequest;
use Modules\Ecommerce\Models\TaxRate;

class TaxRateController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        return view('ecommerce::tax-rates.index', [
            'title' => __('ecommerce.tax_rates.title'),
            'taxRates' => TaxRate::query()
                ->orderBy('priority')
                ->orderBy('name')
                ->paginate(20),
            'abilities' => [
                'create' => $this->allows($request, Permission::TaxCreate->value),
                'update' => $this->allows($request, Permission::TaxUpdate->value),
                'delete' => $this->allows($request, Permission::TaxDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new TaxRate(['is_active' => true, 'priority' => 0]));
    }

    public function edit(TaxRate $taxRate): View
    {
        return $this->form($taxRate);
    }

    public function store(TaxRateRequest $request): RedirectResponse
    {
        TaxRate::query()->create($request->attributesForModel());

        return $this->done('created');
    }

    public function update(TaxRateRequest $request, TaxRate $taxRate): RedirectResponse
    {
        $taxRate->update($request->attributesForModel());

        return $this->done('updated');
    }

    public function destroy(TaxRate $taxRate): RedirectResponse
    {
        $taxRate->delete();

        return back()->with('success', __('ecommerce.notices.deleted'));
    }

    protected function form(TaxRate $taxRate): View
    {
        return view('ecommerce::tax-rates.form', [
            'title' => __('ecommerce.tax_rates.'.($taxRate->exists ? 'edit' : 'create')),
            'taxRate' => $taxRate,
        ]);
    }

    protected function done(string $notice): RedirectResponse
    {
        return redirect()
            ->route('admin.ecommerce.tax-rates.index')
            ->with('success', __('ecommerce.notices.'.$notice));
    }
}
