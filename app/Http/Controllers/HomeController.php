<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ListsPosts;
use App\Support\CatalogQuery;
use App\Support\PostPresenter;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\PageBlockRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class HomeController extends FrontendController
{
    use ListsPosts;

    public function index(): View
    {
        $home = Page::home();
        $metaDescription = null;

        if ($home !== null) {
            $homeTranslation = $home->translations()
                ->where('locale', app()->getLocale())
                ->first()
                ?? $home->translations()->first();
            $metaDescription = $homeTranslation?->description;
        }

        if ($home !== null && $home->template !== null) {
            $template = PageTemplate::get($home->template);
            $blocks = app(PageBlockRenderer::class)->payload($home);

            if ($template !== null && $blocks !== []) {
                return $this->render('frontend.pages.home', [
                    'heading' => __('frontend.latest_posts'),
                    'subheading' => __('frontend.latest_posts_subtitle'),
                    'metaDescription' => $metaDescription,
                    'template' => [
                        'key' => $template->key,
                        'label' => $template->get('label'),
                        'blocks' => $template->get('blocks') ?? [],
                    ],
                    'blocks' => $blocks,
                ]);
            }
        }

        $posts = $this->publishedPostsQuery()
            ->latest()
            ->paginate((int) config('frontend.per_page', 9))
            ->through(fn ($post) => PostPresenter::post($post))
            ->toArray();

        return $this->render('frontend.pages.home', [
            'heading' => __('frontend.latest_posts'),
            'subheading' => __('frontend.latest_posts_subtitle'),
            'metaDescription' => $metaDescription,
            'posts' => $posts,
            'template' => null,
            'blocks' => [],
        ]);
    }

    public function search(Request $request, CatalogQuery $catalog): View
    {
        $search = trim((string) $request->query('q', ''));

        $products = $search !== ''
            ? $catalog->paginate($request, null, (int) config('frontend.per_page', 12))->toArray()
            : ['data' => [], 'total' => 0, 'links' => [], 'last_page' => 1, 'current_page' => 1];

        $posts = $this->publishedPostsQuery()
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'translations',
                fn (Builder $query) => $query->where('title', 'like', "%{$search}%")
            ))
            ->latest()
            ->paginate((int) config('frontend.per_page', 9))
            ->withQueryString()
            ->through(fn ($post) => PostPresenter::post($post))
            ->toArray();

        return $this->render('frontend.pages.search', [
            'search' => $search,
            'products' => $products,
            'posts' => $posts,
        ]);
    }
}
