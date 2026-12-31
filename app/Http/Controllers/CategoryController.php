<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ListsPosts;
use App\Support\PostPresenter;
use Digbly\Core\Blog\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoryController extends FrontendController
{
    use ListsPosts;

    public function show(string $slug, Request $request): View|RedirectResponse
    {
        $category = Category::query()
            ->with('translations')
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        $activeTranslation = $category->translations->firstWhere('locale', app()->getLocale());

        if ($activeTranslation !== null && $activeTranslation->slug !== $slug) {
            return $this->canonicalRedirect($request, 'categories/'.$activeTranslation->slug);
        }

        $posts = $category->posts()
            ->published()
            ->with($this->postRelations())
            ->latest()
            ->paginate((int) config('frontend.per_page', 9))
            ->through(fn ($post) => PostPresenter::post($post))
            ->toArray();

        $translation = $category->resolvedTranslation();

        return $this->render('frontend.pages.category', [
            'category' => PostPresenter::category($category),
            'posts' => $posts,
            'heading' => $translation?->name ?? $category->getKey(),
            'subheading' => $translation?->description,
        ]);
    }
}
