---
name: security-hardening-standards
description: >-
  Application security guardrails for RBAC and sensitive-field masking, DOM XSS
  prevention, CSP/security headers, cookie flags, token URL protection, password
  policies, festival-edition scoping, config-backed env reads, and Sakura Rental
  Server vs. local dev permissions. Use when adding or modifying controllers,
  policies, exports (CSV/PDF), quick search, Blade/JS rendering, authentication,
  cookies, middleware, seeders, or user/staff requests.
---

# セキュリティ堅牢化・認可規約

## 1. RBAC・機微情報保護（`viewer` 権限の遮断）

- **スタッフ `access_token`（マイシフトURL / QR / 名札カード）**:
  - 閲覧・出力は `StaffPolicy::viewToken()`（`admin` / `operator` のみ許可）で必ず保護する。
  - `StaffController::qr()`・`StaffPrintController` は `viewToken` を必須化し、`ExportStaffCsvAction` は権限外で「マイシフトURL」列ごと除外する。
  - `StaffPresenter::toModalPayload()` は `canViewToken` が `false` のとき `qr_url` / `print_card_url` を空文字にする。
  - `PdfReportKey::StaffCards` は `alwaysContainsSensitive() === true` を維持し、スナップショット保存時は常に `contains_sensitive = true`（`viewer` はダウンロード 403、カタログ非表示）とする。
- **出店者個人情報・評価・インシデント**:
  - `VendorPolicy::viewSensitive()` を一覧画面だけでなく、CSVエクスポート（`ExportVendorsCsvAction` / `ExportGozaSettlementCsvAction`）・事後精算画面（`GozaSettlementController`）・クイック検索（`GlobalSearchService` + `Vendor::scopeSearch($keyword, $includeSensitive)`）まで一貫適用する。
  - 権限外（`viewer`）では機微列を出力から除外し、検索対象（`contact_person` / `contact` / `email`）および返却 `subtitle` にも含めない。
- **ユーザー管理一覧・プロフィール導線**:
  - `UserPolicy::viewAny()` は `admin` / `operator` のみ許可する。`UserController::profile()` もリダイレクト前に `viewAny` を検証し、ヘッダーのプロフィールリンクは `@can('viewAny', App\Models\User::class)` で制御する。

## 2. DOM XSS 防止・入力検証

- JavaScript 内でユーザー入力・APIレスポンスを `innerHTML` に展開しないこと。`document.createElement()` + `textContent` + `replaceChildren()` を使用する。
- スタッフ登録・更新・セルフ登録・飛び込み登録（`StoreStaffJoinRequest`, `StoreStaffRequest`, `UpdateStaffRequest`, `StoreWalkInStaffRequest`）の `name` / `kana` には `App\Rules\NoHtmlTags`（`CsvCellSanitizer::hasHtmlTag()` 再利用）を適用する。

## 3. セキュリティヘッダ・CSP・Cookie・トークンURL

- **`ContentSecurityPolicy` ミドルウェア**:
  - `X-Content-Type-Options: nosniff`・`X-Frame-Options: SAMEORIGIN`・`Referrer-Policy`・`Permissions-Policy`・（HTTPS時の）`Strict-Transport-Security` は **JSON / API レスポンスにも常時付与**する。
  - HTML 向け CSP には `form-action 'self'` を含める。
  - コントローラやルート側で既に設定済みのより厳格な `Content-Security-Policy`（例: サンドボックスSVG配信）や `Referrer-Policy`（例: `no-referrer`）は上書きしない。
- **トークン付きURL（`/my/shift/{token}*`）**:
  - `ProtectTokenUrlResponse` ミドルウェアを適用し、`Referrer-Policy: no-referrer`・`X-Robots-Tag: noindex, nofollow`・`Cache-Control: no-store, no-cache, must-revalidate, private` を付与する。
- **Cookie 属性**:
  - `staff_token` 長期 Cookie は `Cookie::make()` で `secure: (bool) (config('session.secure') ?? $request->isSecure())`・`httpOnly: true`・`sameSite: 'lax'` を明示指定する。
- **公開フォームのレート制限**:
  - 未認証 `POST /join` は `throttle:5,1` を維持する。受付期間外は必ず Web セルフ登録機能をオフにする。

## 4. パスワード・認証・回次スコープ・設定参照

- ユーザー作成・更新時のパスワードは `Password::min(10)->letters()->numbers()` を必須化する。
- 本人編集かつ新パスワード入力時のみ `current_password` 検証を必須化する（管理者による他ユーザーのパスワードリセット時は不要）。モーダル側でも本人編集時のみ `#user-current-password-group` を表示・有効化する。
- 班長要請など日付ベースで `Timetable` を引く際は、必ず `->where('festival_edition_id', $editionSection->festival_edition_id)` で開催回次スコープを絞り込む。
- アプリやシーダーから `env()` を直接呼ばず、`config/*.php`（例: `config('festival.seed_admin.*')`）経由で参照し、テストで `config()->set()` による検証を可能にする。
- `UserSeeder` では `app()->isProduction()` 時に既定メールアドレス（`admin@example.com`）や弱い／12文字未満のパスワードを `RuntimeException` で拒否する。

## 5. 環境・パーミッション（本番さくら vs ローカル開発）

- PHP コード内での `0777` / `0666` 指定（`mkdir`, `File::ensureDirectoryExists`, `chmod`）は禁止する。
- **本番環境（さくらのレンタルサーバー スタンダードプラン / `aramashi:users`）**:
  - PHP は `aramashi` ユーザー自身で実行され、`users` グループは他契約者と共有されるため、グループ書込も排除する。
  - `.env`: `0600` ／ `storage/`・`bootstrap/cache/`: ディレクトリ `0700`・ファイル `0600` ／ `public/`: ディレクトリ `0755`・ファイル `0644`。
  - `.env` 本番値: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`。
- **ローカル開発環境**:
  - Webサーバーが `nobody:nobody`、CLI／ファイル所有者が `tonoaki_sato:wheel` で別ユーザーのため、`.env` を `0600` / `0640` に変更するとブラウザアクセスが 500 エラーになる。ローカル `.env` は `0644` を維持する。

## 6. Blade / テスト時の落とし穴

- Blade の単一行 `@php($var = ...)` は同ファイル内に `@php ... @endphp` ブロックがあるとコンパイルエラー（`unexpected token "endforeach"` 等）を起こす場合があるため、常に `@php ... @endphp` のブロック形式を使用する。
- テスト内で `$this->app['env'] = 'production'` とした状態で `$this->seed(SomeSeeder::class)` を呼ぶと `ConfirmableTrait` が確認なしでスキップするため、本番ガードの単体検証は `app(UserSeeder::class)->run()` を直接呼び出す。
