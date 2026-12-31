<?php

namespace App\Support;

use Digbly\Core\Blog\Models\Category as BlogCategory;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Http\Request;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Product;

/**
 * Resolves canonical and cross-language URLs for translated storefront content.
 */
class LocalizedUrlResolver
{
    /**
     * The canonical URL for the current request and active locale.
     */
    public function canonicalUrl(Request $request): string
    {
        $locale = app()->getLocale();

        return $this->withQuery(
            home_url($this->localizedPath($request, $locale), $locale),
            $request
        );
    }

    /**
     * The URL of the current page in another locale, resolving translated slugs.
     */
    public function switchUrl(Request $request, string $locale): string
    {
        return $this->withQuery(
            home_url($this->localizedPath($request, $locale), $locale),
            $request
        );
    }

    /**
     * Build the locale-neutral path for the current route, replacing a content
     * slug with its translation in the target language when one exists.
     */
    public function localizedPath(Request $request, string $locale): string
    {
        $path = $this->basePath($request);
        $route = $request->route();
        $routeName = (string) $route?->getName();
        $slug = $route?->parameter('slug');

        if (! is_string($slug) || $slug === '') {
            return $path;
        }

        if (str_ends_with($routeName, 'products.show')) {
            $translated = $this->translatedSlug('product', $slug, $locale);

            return $translated !== null ? 'products/'.$translated : $path;
        }

        if (str_ends_with($routeName, 'collections.show')) {
            $translated = $this->translatedSlug('category', $slug, $locale);

            return $translated !== null ? 'collections/'.$translated : $path;
        }

        if (str_ends_with($routeName, 'posts.show')) {
            $translated = $this->translatedSlug('post', $slug, $locale);

            return $translated !== null ? 'posts/'.$translated : $path;
        }

        if (str_ends_with($routeName, 'categories.show')) {
            $translated = $this->translatedSlug('blog-category', $slug, $locale);

            return $translated !== null ? 'categories/'.$translated : $path;
        }

        if (str_ends_with($routeName, 'pages.show')) {
            return $this->translatedSlug('page', $slug, $locale) ?? $path;
        }

        return $path;
    }

    /**
     * Resolve the slug of the same content item in the requested locale.
     */
    public function translatedSlug(string $type, string $slug, string $locale): ?string
    {
        return match ($type) {
            'product' => Product::query()
                ->published()
                ->with('translations')
                ->whereHas('translations', fn ($query) => $query->where('slug', $slug))
                ->first()
                ?->translations
                ->firstWhere('locale', $locale)
                ?->slug,
            'category' => Category::query()
                ->with('translations')
                ->whereHas('translations', fn ($query) => $query->where('slug', $slug))
                ->first()
                ?->translations
                ->firstWhere('locale', $locale)
                ?->slug,
            'post' => Post::query()
                ->published()
                ->with('translations')
                ->whereHas('translations', fn ($query) => $query->where('slug', $slug))
                ->first()
                ?->translations
                ->firstWhere('locale', $locale)
                ?->slug,
            'blog-category' => BlogCategory::query()
                ->with('translations')
                ->whereHas('translations', fn ($query) => $query->where('slug', $slug))
                ->first()
                ?->translations
                ->firstWhere('locale', $locale)
                ?->slug,
            'page' => Page::query()
                ->where('status', PageStatus::Published)
                ->with('translations')
                ->whereHas('translations', fn ($query) => $query->where('slug', $slug))
                ->first()
                ?->translations
                ->firstWhere('locale', $locale)
                ?->slug,
            default => null,
        };
    }

    /**
     * The request path without its locale prefix.
     */
    protected function basePath(Request $request): string
    {
        $segments = $request->segments();
        $languages = setting('multiple_language', 'none') === 'prefix'
            ? Language::languages()
            : collect();

        if ($segments !== [] && $languages->has($segments[0])) {
            array_shift($segments);
        }

        return implode('/', $segments);
    }

    protected function withQuery(string $url, Request $request): string
    {
        $query = $request->getQueryString();

        return $query !== null && $query !== '' ? $url.'?'.$query : $url;
    }
}
