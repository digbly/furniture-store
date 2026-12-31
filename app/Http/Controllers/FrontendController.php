<?php

namespace App\Http\Controllers;

use App\Support\BrandData;
use App\Support\CartManager;
use App\Support\NavigationData;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Support\SidebarRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class FrontendController extends Controller
{
    /**
     * Render a public Blade view with the data every public page shares.
     *
     * @param  array<string, mixed>  $data
     */
    protected function render(string $view, array $data = []): View
    {
        $navigation = app(NavigationData::class);

        return view($view, array_merge([
            'siteName' => app(BrandData::class)->name(),
            'siteLogo' => app(BrandData::class)->logoUrl(),
            'messages' => trans('frontend'),
            'navMenu' => $navigation->menu('primary'),
            'secondaryNav' => $navigation->menu('secondary'),
            'footerSupportNav' => $navigation->menu('footer_support'),
            'footerPolicyNav' => $navigation->menu('footer_policy'),
            'cart' => app(CartManager::class)->summary(),
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
                'warning' => session('warning'),
            ],
            'sidebarWidgets' => app(SidebarRenderer::class)->payload('sidebar'),
        ], $data));
    }

    /**
     * Permanently redirect to the canonical URL for the active locale while
     * preserving the request query string.
     */
    protected function canonicalRedirect(Request $request, string $uri): RedirectResponse
    {
        $url = home_url($uri, app()->getLocale());
        $query = $request->getQueryString();

        return redirect()->to($query !== null && $query !== '' ? $url.'?'.$query : $url, 301);
    }
}
