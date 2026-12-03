<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        $categories = Category::query()
            ->withCount('polls')
            ->orderBy('title')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        $title = $request->validated('title');

        Category::create([
            'title' => $title,
            'normalized_title' => Category::normalize($title),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Категория успешно создана.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $title = $request->validated('title');

        $category->update([
            'title' => $title,
            'normalized_title' => Category::normalize($title),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Категория успешно обновлена.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $totalPollsCount = $category->polls()->withTrashed()->count();

        if ($totalPollsCount > 0) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', "Невозможно удалить категорию: в ней есть опросы ({$totalPollsCount}), включая удалённые.");
        }

        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Категория успешно удалена.');
    }
}
