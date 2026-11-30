# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## プロジェクト概要

4択・複数選択形式のクイズ Web アプリ（Udemy 講義教材ベース）。**管理者**（Fortify 認証）がカテゴリー・クイズ・解説を管理し、**プレイヤー**（認証なし）が挑戦する 2 レイヤー構成。Laravel 13 + Inertia v3 + React 19 + TypeScript、Laravel 公式 React Starter Kit ベース。

仕様の一次情報は `docs/`（`requirements.md` 要件定義 / `screen-design.md` 画面設計 / `er.drawio`）。実装状況表とセットアップ手順は `README.md` にある。機能を実装したら README の「ルーティング」「実装状況」表も更新する。

## コマンド

すべて Sail 経由（`./vendor/bin/sail`、以下 `sail`）で実行する。**`npm` をホストの macOS で直接実行しない**（Rollup / Tailwind oxide のネイティブバイナリ差異でエラーになる）。

```bash
sail up -d                          # app / mysql / redis / mailpit 起動
sail npm run dev                    # Vite 開発サーバー（Wayfinder の型も自動再生成）
sail npm run build
sail artisan migrate:fresh --seed   # 管理者 test@example.com / password を作成

# テスト（Pest 4）
sail pest                                          # 全件
sail pest tests/Feature/Admin/CategoryStoreTest.php  # ファイル単位
sail pest --filter=カテゴリーを登録できる              # テスト名で絞り込み
sail composer test                                 # config:clear → Pint チェック → artisan test

# 静的解析・整形
sail composer lint            # Pint で整形（lint:check は差分チェックのみ）
sail npm run lint             # ESLint --fix（lint:check はチェックのみ）
sail npm run format           # Prettier（resources/ 配下）
sail npm run types:check      # tsc --noEmit
sail composer ci:check        # ESLint・Prettier チェック → types:check → composer test を一括実行
```

- Sail コンテナの PHP は 8.5（`compose.yaml` の runtime）。`composer.json` の要件は `^8.4` で、CI は両方で回る。
- テストは SQLite ではなく **MySQL の `testing` DB** を使う（`phpunit.xml`）。Sail の mysql コンテナ起動が必須。`testing` DB は mysql ボリューム初回作成時に Sail の init スクリプトで作られる。
- `.env.example` の `DB_HOST=127.0.0.1` はホスト実行向け。Sail では `DB_HOST=mysql`。
- コミット前に `lint:check` / `npm run lint` / `types:check` / `pest` を通す。

### CI（`.github/workflows/`）

- トリガーは `develop` / `main` / `master` / `workos` への push・PR。作業ブランチ `dev` への push では走らず、`main` への PR で走る。
- `lint.yml` は Pint・Prettier・ESLint を**修正モード**で実行する（自動修正できない ESLint エラーのみ失敗）。`types:check` は CI にないのでローカルで必ず通す。
- `tests.yml` は PHP 8.4 / 8.5 マトリクス。`npm run build` を実行してから `pest`（Vite manifest と Wayfinder 生成物が必要なため）。

## アーキテクチャ

### Inertia のページ解決とレイアウト

- `Inertia::render('admin/categories/index')` → `resources/js/pages/admin/categories/index.tsx`。
- レイアウトは `resources/js/app.tsx` の `layout` でページ名のプレフィックスから**自動付与**される（`auth/*` → `AuthLayout`、`settings/*` → `[AppLayout, SettingsLayout]`、それ以外 → `AppLayout`）。ページ側でレイアウトをラップしない。
- パンくずはページコンポーネントの静的プロパティで渡す: `Page.layout = { breadcrumbs: [...] }`。
- 全ページ共有 props（`name` / `auth.user` / `sidebarOpen`）は `HandleInertiaRequests::share()` で定義し、型は `resources/js/types/global.d.ts` の `InertiaConfig.sharedPageProps` 拡張で付ける。共有 props を追加したら両方更新する。
- フロント側のモデル型は `resources/js/types/models.ts` に手書きで持つ（コントローラで `get([...])` したカラムと合わせる）。`types/index.ts` が再エクスポートしているので `import type { Category } from '@/types'` で使う。
- 既存ページのパターン（`pages/admin/categories/`）: 登録フォームは `<Form>` の render props `{({ processing, errors }) => ...}` と `InputError` でエラーを表示する。削除は `Dialog` で確認してから `router.delete(destroy(id).url, { preserveScroll: true })`。

### Wayfinder（ルート・アクションの型生成）

- URL をハードコードしない。名前付きルートは `@/routes/...`（例: `import { index, destroy } from '@/routes/admin/categories'`）、コントローラアクションは `@/actions/App/Http/Controllers/...` から import する。
- フォームは `<Form {...CategoryController.store.form()}>` の形（`vite.config.ts` で `formVariants: true`）。
- `resources/js/actions` / `routes` / `wayfinder` は **gitignore された生成物**。clone 直後やルート・コントローラ変更後は `sail npm run dev` / `build` 実行中に再生成される（手動なら `sail artisan wayfinder:generate --with-form`）。生成前は `types:check` が失敗する。手で編集しない。

### フラッシュトースト

サーバー側で `Inertia::flash('toast', ['type' => 'success', 'message' => __('...')])` を積んでリダイレクトすると、`app.tsx` でグローバルにマウントされた `Toaster`（`components/ui/sonner.tsx`）内の `useFlashToast` が router の `flash` イベントを拾って sonner で表示する。`type` は `success | info | warning | error`（`types/ui.ts` の `FlashToast`）。テストでは `->assertInertiaFlash('toast', [...])` で検証する。

### 認証・ルーティング

- 認証は Fortify（`config/fortify.php` の `home` は `/admin/categories`）。ログイン等の画面は `FortifyServiceProvider::configureViews()` で `auth/*` ページに割り当て。Starter Kit 由来の登録・メール認証・2FA・設定画面（`routes/settings.php`）も有効なまま残っている。
- `/` はログイン状態に応じて `admin.categories.index` か `login` にリダイレクト。
- 管理ルートは `routes/web.php` の `auth` + `verified` グループ内、`/admin` プレフィックス・`admin.` 名前空間。`verified` があるので、テストのユーザーはメール認証済みである必要がある（`User::factory()` の既定は認証済み、未認証のケースは `->unverified()`）。
- プレイヤー用ルート（PS-01〜05、`PlayController` 系）は未実装で、URL 設計は `docs/screen-design.md` §2.1。
- 設計書と実装の差分:
  - §2.2 にある `/admin/login` と `LoginController` は作らず、Fortify の `/login` を使っている。
  - 設計上 PS-01 は `/` だが、今の `/` は管理画面向けのリダイレクトになっている。プレイヤー側を実装するときに置き換える。ルート名 `home` は auth レイアウト（`layouts/auth/*`）のロゴリンクが `home()` で参照しているので、名前は残す。

### ドメインモデルと業務ルール

- `categories 1─< quizzes 1─< options`。削除は **DB の外部キー `ON DELETE CASCADE`** で連鎖する（R-06）。Eloquent のモデルイベントは子レコードに対して発火しない。
- モデルは `$fillable` プロパティではなく `#[Fillable([...])]` 属性（Laravel 13）を使う。`Option::is_correct` は boolean キャスト。
- ファクトリーは `UserFactory` だけ。`Category` / `Quiz` / `Option` には `HasFactory` もファクトリーもないので、テストでは `Model::create()` で作るか、必要になったらファクトリーを追加する。
- 業務ルール: 選択肢は 4 件固定（R-02）、正解は 1 件以上で複数可（R-03）、選択集合が正解集合と**完全一致のみ正解**・部分点なし（R-04）。判定は `Quiz::isCorrectAnswer()` に実装済み。
- スコア・回答履歴は DB に保存しない（セッション内集計のみ）。`players` / `answers` テーブルは追加しない方針。

## 規約

- バリデーションはコントローラに書かず `app/Http/Requests/Admin/` のフォームリクエストに置く。
- 画面 ID（AS-xx / PS-xx）・機能 ID（A-xx / P-xx）・ルール ID（R-xx）は設計ドキュメントの採番に合わせ、コードコメントでも同じ ID を参照する（既存コントローラ・ページ参照）。
- 仕様・命名は「講義は参考、ベストプラクティス優先」（例: `is_correct` は講義の SMALLINT ではなく boolean）。判断根拠は `docs/screen-design.md` §9。
- Pest テストは日本語のテスト名、`describe` でグルーピング、境界値はデータセット（`->with([...])`）で書く。`tests/Feature` には `RefreshDatabase` が `tests/Pest.php` で自動適用される。
- フロント: Prettier（4 スペース・シングルクォート・Tailwind クラス並び替え）、ESLint で `import type` の分離、import 順（アルファベット順）、`curly: all`、制御文の前後の空行を強制（`components/ui/*` は ESLint の対象外）。React Compiler（babel プラグイン）が有効なので手動の `useMemo` / `useCallback` は基本不要。UI 部品は shadcn/ui（`components.json`、new-york / lucide）で `components/ui/` に置く。
- ブランチは `dev` で作業し `main` へ PR。PR の作成はリポジトリオーナーが行う。
