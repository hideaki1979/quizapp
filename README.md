# La-quizApp

4択・複数選択形式のクイズに挑戦できる Web アプリケーション。

**管理者（Admin）** がカテゴリー・クイズ・解説を管理し、**プレイヤー（Player）** はアカウント登録なしでクイズに挑戦できる 2 レイヤー構成。1 問につき正解選択肢は複数あり得て、**すべての正解を過不足なく選んだ場合のみ正解**と判定する。

- 要件定義: [docs/requirements.md](docs/requirements.md)
- 画面設計: [docs/screen-design.md](docs/screen-design.md)
- ER 図: [docs/er.drawio](docs/er.drawio)

---

## 技術スタック

| 区分 | 採用技術 |
| --- | --- |
| バックエンド | PHP 8.4 / Laravel 13 |
| 認証 | Laravel Fortify（公式 React Starter Kit ベース） |
| フロントエンド | React 19 + TypeScript + Inertia.js v3 |
| UI | Tailwind CSS v4 / Radix UI（shadcn/ui） / lucide-react / sonner |
| ルート型生成 | Laravel Wayfinder |
| ビルド | Vite 8 |
| DB | MySQL 8.4 |
| 開発環境 | Laravel Sail（Docker: app / mysql / redis / mailpit） |
| テスト | Pest 4 |
| 静的解析・整形 | Pint / ESLint / Prettier / tsc |

---

## セットアップ

Docker Desktop が起動していることを前提とする。

```bash
# 1. 依存パッケージ（PHP）をインストール
#    Sail 起動前は Composer が未インストールでも公式イメージで実行できる
docker run --rm -v "$(pwd)":/opt -w /opt laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs

# 2. 環境変数ファイルを作成
cp .env.example .env
```

`.env` を Sail 用に修正する（`.env.example` はホスト実行を想定した値になっている）。

```dotenv
APP_NAME=La-quizApp
DB_HOST=mysql        # ← 127.0.0.1 から変更（compose のサービス名）
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

```bash
# 3. コンテナ起動
./vendor/bin/sail up -d

# 4. アプリケーションキー生成・マイグレーション・シード
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed

# 5. フロントエンド依存インストール＆開発サーバー起動
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

ブラウザで http://localhost を開く。

| サービス | URL |
| --- | --- |
| アプリ | http://localhost |
| Mailpit（メール確認） | http://localhost:8025 |

シードで作成される管理者アカウント（`DatabaseSeeder`）:

| メールアドレス | パスワード |
| --- | --- |
| test@example.com | password |

> **注意**: `npm` コマンドは必ず `./vendor/bin/sail npm ...` でコンテナ内実行する。ホストの macOS で直接実行すると、Rollup / Tailwind oxide のネイティブバイナリ差異によりエラーになる。

`sail` エイリアスを設定しておくと以降のコマンドが短くなる。

```bash
alias sail='[ -f sail ] && sh sail || sh vendor/bin/sail'
```

---

## よく使うコマンド

すべて `./vendor/bin/sail` 経由で実行する。

```bash
# 開発
sail up -d                 # コンテナ起動
sail down                  # コンテナ停止
sail npm run dev           # Vite 開発サーバー
sail npm run build         # 本番ビルド
sail artisan migrate:fresh --seed   # DB リセット＋シード
sail artisan tinker

# テスト
sail pest                        # 全テスト
sail pest --filter=CategoryStore # 絞り込み実行

# 整形・Lint（CI の lint.yml と同じコマンド）
sail composer lint         # Pint（PHP 整形）
sail npm run lint          # ESLint（--fix あり）
sail npm run format        # Prettier

# ローカルのみのチェック（CI では実行されない）
sail composer lint:check   # Pint（差分チェックのみ）
sail npm run types:check   # tsc --noEmit
sail composer ci:check     # ESLint・Prettier チェック → types:check → composer test を一括実行
```

CI（GitHub Actions）では以下が走る。PR を出す前にローカルで通しておくこと。

- `.github/workflows/lint.yml` — Pint / Prettier / ESLint を修正モードで実行（自動修正できない ESLint エラーのみ失敗）。型チェックは含まれない
- `.github/workflows/tests.yml` — PHP 8.4・8.5 マトリクスで `pest`（MySQL サービス使用）

---

## ディレクトリ構成

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # 管理画面（AS-01〜AS-07）
│   │   └── Settings/       # プロフィール・セキュリティ設定
│   ├── Middleware/         # Inertia 共有データ・外観設定
│   └── Requests/           # フォームリクエスト（バリデーション）
├── Models/                 # Category / Quiz / Option / User
└── Actions/Fortify/        # 認証まわりのアクション

resources/js/
├── pages/                  # Inertia ページコンポーネント
│   ├── admin/categories/   # 管理画面
│   ├── auth/               # ログイン・パスワードリセット等
│   └── settings/
├── components/ui/          # shadcn/ui ベースの共通 UI
├── layouts/                # レイアウト
├── actions/ · routes/      # Wayfinder 自動生成（手で編集しない）
└── types/

database/migrations/        # categories → quizzes → options
docs/                       # 要件定義・画面設計・ER 図
tests/Feature/              # Pest フィーチャーテスト
```

`resources/js/actions` と `resources/js/routes` は Laravel Wayfinder が Vite ビルド時に自動生成する。コントローラやルートを変更したら再生成される。

---

## データモデル

```text
categories 1 ──< quizzes 1 ──< options
users（管理者）
```

| テーブル | 主なカラム |
| --- | --- |
| `categories` | `name`, `description` |
| `quizzes` | `category_id`(FK), `question`, `explanation` |
| `options` | `quiz_id`(FK), `content`, `is_correct`(boolean) |
| `users` | Fortify 標準（管理者アカウント） |

外部キーは `ON DELETE CASCADE`。カテゴリーを削除すると所属クイズとその選択肢も連鎖削除される。

正誤判定は `Quiz::isCorrectAnswer()`（[app/Models/Quiz.php](app/Models/Quiz.php)）に実装。選択された選択肢 ID の集合が正解選択肢 ID の集合と**完全一致**した場合のみ `true` を返す（部分点なし）。

---

## ルーティング

### 管理（`/admin` プレフィックス・`auth` および `verified` ミドルウェア）

| メソッド | URL | 画面 | 状態 |
| --- | --- | --- | --- |
| GET | `/admin/categories` | AS-02 カテゴリー一覧 | ✅ 実装済み |
| GET | `/admin/categories/create` | AS-03 カテゴリー新規登録 | ✅ 実装済み |
| POST | `/admin/categories` | （登録処理） | ✅ 実装済み |
| DELETE | `/admin/categories/{category}` | （カスケード削除） | ✅ 実装済み |
| GET | `/admin/categories/{category}` | AS-04 カテゴリー詳細 | ⬜ 未実装 |
| GET/PUT | `/admin/categories/{category}/edit` | AS-05 カテゴリー編集 | ⬜ 未実装 |
| GET/POST | `/admin/categories/{category}/quizzes/create` | AS-06 クイズ新規登録 | ⬜ 未実装 |
| GET/PUT | `/admin/quizzes/{quiz}/edit` | AS-07 クイズ編集 | ⬜ 未実装 |

認証（AS-01）は Fortify の `/login` を利用。`/` にアクセスすると、ログイン済みならカテゴリー一覧へ、未ログインならログイン画面へリダイレクトする。

### プレイヤー（認証不要）

`PlayController` 系（PS-01〜PS-05）は未実装。URL 設計は [docs/screen-design.md](docs/screen-design.md) §2.1 を参照。

---

## 実装状況

| レイヤー | 機能 | 状態 |
| --- | --- | --- |
| 管理 | ログイン・ログアウト（A-01） | ✅ |
| 管理 | カテゴリー一覧（A-02） | ✅ |
| 管理 | カテゴリー登録（A-03） | ✅ |
| 管理 | カテゴリー削除（A-04） | ✅ |
| 管理 | カテゴリー編集（A-04） | ⬜ |
| 管理 | クイズ追加・編集・削除（A-05〜A-07） | ⬜ |
| 管理 | 解説の追加・編集（A-08） | ⬜ |
| プレイヤー | カテゴリー選択・ランダム出題・回答（P-01〜P-06） | ⬜ |
| プレイヤー | リザルト表示・再挑戦導線（P-07〜P-08） | ⬜ |

データモデル（`categories` / `quizzes` / `options`）と正誤判定ロジックは実装済みのため、プレイヤー側は画面・コントローラの追加が中心となる。

---

## 開発上の約束ごと

- ブランチは `dev` で作業し、`main` へ PR を出す。PR の作成はリポジトリオーナーが行う。
- コミット前に `sail composer lint:check` / `sail npm run lint` / `sail npm run types:check` / `sail pest` を通す。
- バリデーションはコントローラに直書きせず、`app/Http/Requests/` のフォームリクエストに寄せる。
- 画面 ID（AS-xx / PS-xx）・機能 ID（A-xx / P-xx）・ルール ID（R-xx）は設計ドキュメントの採番に合わせる。コード中のコメントでも同じ ID を参照する。
