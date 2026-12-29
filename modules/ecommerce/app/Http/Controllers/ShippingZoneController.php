<?php

namespace Modules\Ecommerce\Http\Controllers;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Http\Requests\ShippingZoneRequest;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;

class ShippingZoneController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        return view('ecommerce::shipping-zones.index', [
            'title' => __('ecommerce.shipping.title'),
            'zones' => ShippingZone::query()
                ->withCount('rates')
                ->orderBy('position')
                ->orderBy('name')
                ->paginate(20),
            'abilities' => [
                'create' => $this->allows($request, Permission::ShippingCreate->value),
                'update' => $this->allows($request, Permission::ShippingUpdate->value),
                'delete' => $this->allows($request, Permission::ShippingDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new ShippingZone(['is_active' => true, 'position' => 0]));
    }

    public function edit(ShippingZone $zone): View
    {
        return $this->form($zone->load('rates'));
    }

    public function store(ShippingZoneRequest $request): RedirectResponse
    {
        return $this->save(new ShippingZone, $request, 'created');
    }

    public function update(ShippingZoneRequest $request, ShippingZone $zone): RedirectResponse
    {
        return $this->save($zone, $request, 'updated');
    }

    public function destroy(ShippingZone $zone): RedirectResponse
    {
        $zone->delete();

        return back()->with('success', __('ecommerce.notices.deleted'));
    }

    protected function form(ShippingZone $zone): View
    {
        return view('ecommerce::shipping-zones.form', [
            'title' => __('ecommerce.shipping.'.($zone->exists ? 'edit' : 'create')),
            'zone' => $zone,
        ]);
    }

    protected function save(ShippingZone $zone, ShippingZoneRequest $request, string $notice): RedirectResponse
    {
        DB::transaction(function () use ($zone, $request): void {
            $zone->fill($request->zoneAttributes())->save();

            $existing = $zone->rates()->get()->keyBy('id');
            $kept = [];

            foreach ($request->rateAttributes() as $rate) {
                $model = $rate['id'] ? $existing->get($rate['id']) : null;

                if ($model) {
                    unset($rate['id']);
                    $model->fill($rate + ['zone_id' => $zone->getKey()])->save();
                } else {
                    unset($rate['id']);
                    $model = new ShippingRate;
                    $model->fill($rate + ['zone_id' => $zone->getKey()])->save();
                }

                $kept[] = $model->getKey();
            }

            $zone->rates()->whereNotIn('id', $kept)->delete();
            $zone->unsetRelation('rates');
        });

        return redirect()
            ->route('admin.ecommerce.shipping-zones.index')
            ->with('success', __('ecommerce.notices.'.$notice));
    }
}
