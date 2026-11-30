<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryStoreRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    /**
     * AS-02 トップ（カテゴリー一覧）を表示する。
     */
    public function index(): Response
    {
        $categories = Category::query()
            ->latest('updated_at')
            ->get(['id', 'name', 'description', 'created_at', 'updated_at']);

        return Inertia::render('admin/categories/index', [
            'categories' => $categories,
        ]);
    }

    /**
     * AS-03 カテゴリー新規登録フォームを表示する。
     */
    public function create(): Response
    {
        return Inertia::render('admin/categories/create');
    }

    /**
     * カテゴリーを登録する（A-03）。
     */
    public function store(CategoryStoreRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('カテゴリーを登録しました。')]);

        return to_route('admin.categories.index');
    }

    /**
     * カテゴリーを削除する（ON DELETE CASCADE でクイズ・選択肢も削除 / R-06）。
     */
    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => __('カテゴリーを削除しました。')]);

        return to_route('admin.categories.index');
    }
}
