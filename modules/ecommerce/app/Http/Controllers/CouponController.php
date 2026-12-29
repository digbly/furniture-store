<?php

namespace Modules\Ecommerce\Http\Controllers;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Http\Requests\CouponRequest;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Product;

class CouponController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request): View
    {
        return view('ecommerce::coupons.index', [
            'title' => __('ecommerce.coupons.title'),
            'coupons' => Coupon::query()->with(['products', 'categories'])->latest()->paginate(20),
            'abilities' => [
                'create' => $this->allows($request, Permission::CouponsCreate->value),
                'update' => $this->allows($request, Permission::CouponsUpdate->value),
                'delete' => $this->allows($request, Permission::CouponsDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new Coupon([
            'type' => Coupon::TYPE_PERCENT,
            'is_active' => true,
            'free_shipping' => false,
            'auto_apply' => false,
            'stackable' => true,
        ]));
    }

    public function edit(Coupon $coupon): View
    {
        return $this->form($coupon);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $coupon = Coupon::query()->create($request->attributesForModel());
            $coupon->products()->sync($request->productIds());
            $coupon->categories()->sync($request->categoryIds());
        });

        return $this->done('created');
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        DB::transaction(function () use ($request, $coupon): void {
            $coupon->update($request->attributesForModel());
            $coupon->products()->sync($request->productIds());
            $coupon->categories()->sync($request->categoryIds());
        });

        return $this->done('updated');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', __('ecommerce.notices.deleted'));
    }

    protected function form(Coupon $coupon): View
    {
        $coupon->loadMissing(['products', 'categories']);

        return view('ecommerce::coupons.form', [
            'title' => __('ecommerce.coupons.'.($coupon->exists ? 'edit' : 'create')),
            'coupon' => $coupon,
            'products' => Product::query()->with('translations')->orderBy('id')->get(),
            'categories' => Category::query()->with('translations')->orderBy('position')->get(),
        ]);
    }

    protected function done(string $notice): RedirectResponse
    {
        return redirect()
            ->route('admin.ecommerce.coupons.index')
            ->with('success', __('ecommerce.notices.'.$notice));
    }
}
