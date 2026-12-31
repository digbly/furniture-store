<?php

namespace App\Http\Controllers;

use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\HtmlSanitizer;
use Digbly\Core\Support\PageBlockRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PageController extends FrontendController
{
    public function show(string $slug, Request $request): View|RedirectResponse
    {
        $page = Page::query()
            ->where('status', PageStatus::Published)
            ->with('translations')
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        $activeTranslation = $page->translations->firstWhere('locale', app()->getLocale());

        if ($activeTranslation !== null && $activeTranslation->slug !== $slug) {
            return $this->canonicalRedirect($request, $activeTranslation->slug);
        }

        $translation = $activeTranslation ?? $page->translations->first();

        $template = $page->template !== null ? PageTemplate::get($page->template) : null;
        $blocks = $template !== null ? app(PageBlockRenderer::class)->payload($page) : [];

        return $this->render('frontend.pages.page', [
            'heading' => $translation?->title,
            'description' => $translation?->description,
            'content' => $translation?->content === null
                ? null
                : app(HtmlSanitizer::class)->sanitize($translation->content),
            'template' => $template !== null ? [
                'key' => $template->key,
                'label' => $template->get('label'),
                'blocks' => $template->get('blocks') ?? [],
            ] : null,
            'blocks' => $blocks,
        ]);
    }
}
