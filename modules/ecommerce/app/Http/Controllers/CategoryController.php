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
use Modules\Ecommerce\Enums\Permission;
use Modules\Ecommerce\Http\Requests\CategoryRequest;
use Modules\Ecommerce\Models\Category;

class CategoryController extends Controller
{
    use AuthorizesAdmin, SyncsTranslations;

    public function index(Request $request): View
    {
        return view('ecommerce::categories.index', [
            'title' => __('ecommerce.categories.title'),
            'categories' => Category::query()
                ->with(['translations', 'parent.translations'])
                ->withCount('products')
                ->orderBy('position')
                ->orderByDesc('created_at')
                ->paginate(20),
            'abilities' => [
                'create' => $this->allows($request, Permission::CategoriesCreate->value),
                'update' => $this->allows($request, Permission::CategoriesUpdate->value),
                'delete' => $this->allows($request, Permission::CategoriesDelete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new Category);
    }

    public function edit(Category $category): View
    {
        return $this->form($category->load('translations'));
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        return $this->save(new Category, $request->validated(), 'created');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        return $this->save($category, $request->validated(), 'updated');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', __('ecommerce.notices.deleted'));
    }

    protected function form(Category $category): View
    {
        return view('ecommerce::categories.form', [
            'title' => __('ecommerce.categories.'.($category->exists ? 'edit' : 'create')),
            'category' => $category,
            'parents' => Category::query()
                ->with('translations')
                ->when($category->exists, fn ($query) => $query->whereKeyNot($category->getKey()))
                ->get(),
            'locales' => Language::formLocales(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function save(Category $category, array $data, string $notice): RedirectResponse
    {
        DB::transaction(function () use ($category, $data): void {
            $category->fill([
                'parent_id' => $data['parent_id'] ?? null,
                'position' => $data['position'] ?? 0,
            ])->save();

            $this->syncTranslations($category, $data['translations']);
        });

        return redirect()
            ->route('admin.ecommerce.categories.index')
            ->with('success', __('ecommerce.notices.'.$notice));
    }
}
