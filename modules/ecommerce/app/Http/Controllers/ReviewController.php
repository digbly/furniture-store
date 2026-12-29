<?php

namespace Modules\Ecommerce\Http\Controllers;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Models\ProductReview;
use Modules\Ecommerce\Services\ReviewService;

class ReviewController extends Controller
{
    use AuthorizesAdmin;

    public function __construct(
        protected ReviewService $reviews
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->allows($request, Permission::ReviewsView->value), 403);

        $status = (string) $request->query('status', '');

        return view('ecommerce::reviews.index', [
            'title' => __('ecommerce.reviews.title'),
            'status' => in_array($status, ['approved', 'pending'], true) ? $status : '',
            'reviews' => ProductReview::query()
                ->with(['product.translations'])
                ->when($status === 'approved', fn ($query) => $query->where('is_approved', true))
                ->when($status === 'pending', fn ($query) => $query->where('is_approved', false))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'abilities' => [
                'update' => $this->allows($request, Permission::ReviewsUpdate->value),
            ],
        ]);
    }

    public function approve(Request $request, ProductReview $review): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::ReviewsUpdate->value), 403);

        $this->reviews->approve($review);

        return back()->with('success', __('ecommerce.reviews.approved'));
    }

    public function reject(Request $request, ProductReview $review): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::ReviewsUpdate->value), 403);

        $this->reviews->reject($review);

        return back()->with('success', __('ecommerce.reviews.rejected'));
    }

    public function destroy(Request $request, ProductReview $review): RedirectResponse
    {
        abort_unless($this->allows($request, Permission::ReviewsUpdate->value), 403);

        $product = $review->product()->first();
        $review->delete();

        if ($product !== null) {
            $this->reviews->recalculateRating($product);
        }

        return back()->with('success', __('ecommerce.reviews.deleted'));
    }
}
