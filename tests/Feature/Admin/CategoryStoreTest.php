<?php

use App\Models\Category;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->validPayload = [
        'name' => 'PHP',
        'description' => 'PHP の基礎に関するカテゴリー',
    ];
});

describe('新規登録画面', function () {
    test('カテゴリー新規登録画面が表示される', function () {
        $this->actingAs($this->user)
            ->get(route('admin.categories.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('admin/categories/create'));
    });

    test('未ログインの場合は新規登録画面にアクセスできない', function () {
        $this->get(route('admin.categories.create'))
            ->assertRedirect(route('login'));
    });
});

describe('登録処理', function () {
    test('カテゴリーを登録できる', function () {
        $this->actingAs($this->user)
            ->post(route('admin.categories.store'), $this->validPayload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.categories.index'))
            ->assertInertiaFlash('toast', [
                'type' => 'success',
                'message' => 'カテゴリーを登録しました。',
            ]);

        // sole() はレコードがちょうど 1 件でなければ例外になる
        $category = Category::query()->sole();

        expect($category->name)->toBe('PHP');
        expect($category->description)->toBe('PHP の基礎に関するカテゴリー');
    });

    test('未ログインの場合は登録できない', function () {
        $this->post(route('admin.categories.store'), $this->validPayload)
            ->assertRedirect(route('login'));

        expect(Category::query()->count())->toBe(0);
    });
});

describe('バリデーション', function () {
    test('入力値が不正な場合は登録されずにエラーが返る', function (array $payload, string $invalidField) {
        $this->actingAs($this->user)
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), $payload)
            ->assertSessionHasErrors($invalidField)
            ->assertRedirect(route('admin.categories.create'));

        expect(Category::query()->count())->toBe(0);
    })->with([
        'カテゴリー名が未入力' => [['name' => '', 'description' => '説明'], 'name'],
        'カテゴリー名がない' => [['description' => '説明'], 'name'],
        'カテゴリー名が256文字' => [['name' => str_repeat('あ', 256), 'description' => '説明'], 'name'],
        '説明が未入力' => [['name' => 'PHP', 'description' => ''], 'description'],
        '説明がない' => [['name' => 'PHP'], 'description'],
        '説明が1001文字' => [['name' => 'PHP', 'description' => str_repeat('あ', 1001)], 'description'],
    ]);

    test('カテゴリー名255文字・説明1000文字は登録できる', function () {
        $this->actingAs($this->user)
            ->post(route('admin.categories.store'), [
                'name' => str_repeat('あ', 255),
                'description' => str_repeat('い', 1000),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.categories.index'));

        expect(Category::query()->count())->toBe(1);
    });
});
