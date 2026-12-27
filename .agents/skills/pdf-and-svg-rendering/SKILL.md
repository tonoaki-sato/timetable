---
name: pdf-and-svg-rendering
description: >-
  DomPDF template CSS/table constraints, PDF/SVG security rules (whitelist
  sanitization, private storage with sandboxed CSP, DOMParser loading, disabled
  PDF JS), and SVG vector site-map canvas rendering quality, zoom, DPR
  alignment, text halo, and in-place DOM update rules. Use when creating or
  editing PDF Blade templates, PDF exporter services/tests, SVG upload/storage/
  sanitization logic, or SVG site-layout editor views and scripts.
---

# PDF (DomPDF) / SVG ベクター図面描画規約

## PDF テンプレート (DomPDF) の CSS・テーブル規約

- 全称セレクタ `*` をリセットスタイル等で使用しないこと（DomPDF 内部で `@page` にマッチしてページ余白が `0` にリセットされ、`position: fixed` の固定ヘッダーを用紙外へ押し出すため）。リセットは `table, th, td, h1, h2, h3, div, span, strong, b, p` など具体的なタグ名を列挙して指定する。
- テーブル列幅に `<colgroup>` / `<col>` を使用しないこと（DomPDF 未サポートのため無視され均等幅にフォールバックする）。列幅は `<style>` ブロック内で `th`（または `td`）のクラスセレクタ（例: `.table th.col-name { width: ...; }`）に対して指定する。
- PDF を生成・検証するテストでは、Content-Type や `%PDF-` ヘッダーに加え、必要に応じて DomPDF インスタンスのページ余白（`$dompdf->getCss()->get_page_styles()['base']->margin_top > 0`）が維持されていることを検証する。

## SVG ベクター図面・キャンバス UI の描画品質・ズーム最適化規約

- **GPU ビットマップ拡大ボケの防止（ネイティブ再ラスタライズの強制）**: SVG 図面やベクターキャンバスを拡大縮小する UI では、ビューポートラッパーに `will-change: transform` や CSS `transform: scale()` を使用してはならない（ブラウザが初期サイズのテクスチャをキャッシュし、拡大時にビットマップ引き伸ばしによるボケ・にじみが発生するため）。拡大表示時は `<svg viewBox="...">` 自体の `width` / `height` 属性およびスタイルに拡大後の実ピクセル寸法（`baseWidth * scale` 等）を直接指定し、常にブラウザのネイティブ解像度でベクター再ラスタライズを実行させること。
- **デバイスピクセル（DPR）整合**: パン座標 `(x, y)` や拡大サイズは `window.devicePixelRatio` を考慮して物理ピクセル単位（`Math.round(val * dpr) / dpr`）で整数スナップさせ、水平・垂直線のサブピクセル分散（アンチエイリアスボケ）を防止すること。
- **ベクター精度とテキストヒンティング無効化**: `<svg>` ルートおよび図形・文字要素には `shape-rendering="geometricPrecision"` および `text-rendering="geometricPrecision"` を付与し、極小文字や極細線のグリッド吸着歪みを防止すること。
- **CAD テキストの白ハロー（視認性保護）**: 図面上の文字（ブース番号・建物名等）が背後のハッチング線や図形境界と干渉してにじまないよう、テキスト要素には `paint-order: stroke fill; stroke: #ffffff; stroke-width: ...; stroke-linejoin: round;` による白フチ（ハロー）処理を適用すること。
- **DOM インプレース更新（イベント整合性の保護）**: SVG 図面上の要素（ノード）を再描画・更新する際は、親 `<g>` 要素そのものを破棄（`remove()` / `innerHTML = ''`）せず、`<g>` 要素を保持したまま内部の子要素のみを再構築するか属性を更新し、バインド済みのイベントリスナー（ドラッグ、ダブルクリック等）を破壊しないこと。

## PDF / SVG セキュリティ規約

- **SVG サニタイズはホワイトリスト方式を徹底する**（`SvgBaseMapSanitizer`）:
  - SVG 名前空間（または未指定）の静的図形・グラデーション・テキスト要素と安全な描画属性のみ残し、`<script>` / `<style>` / `<animate*>` / `<set>` / `<a>` / `<use>` / `<image>` / `<foreignObject>` / 外部名前空間要素・`on*` 属性・コメント・処理命令はすべて除去する。
  - `url(...)` 参照はローカルフラグメント `url(#id)` のみ許可し、`style` 属性は安全なプロパティ単位で検証・再構築する。DTD 内部サブセット（エンティティ宣言）を含む SVG は拒否する。
- **カスタムアップロード資産の非公開保存とサンドボックス配信**:
  - 白地図・来場者マップ等のアップロード済み SVG / PDF / 画像は `public/` 直置きを禁止し、`Storage::disk('local')`（`storage/app/private`）へ保存する。
  - 配信は認証・認可付き専用ルートから `resolveFullPath()`（`realpath` によるディレクトリ包含チェック）経由で返却し、SVG には `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox` と `X-Content-Type-Options: nosniff` を付与する。`public/.htaccess` でも `.svg` 向けの同等ヘッダを多層防御として維持する。
  - Presenter の配信 URL にはパス由来のハッシュ（`v` クエリ）を付与し、差し替え時のブラウザキャッシュ残りを防ぐ。
- **フロントエンド SVG 読み込み**:
  - `fetch()` した SVG テキストを `innerHTML` で挿入せず、`new DOMParser().parseFromString(svgText, 'image/svg+xml')` で検証したうえで `document.importNode()` + `replaceChildren()` を用いて安全にマウントする（`credentials: 'same-origin'` 指定）。
- **DomPDF 堅牢化**:
  - `config/dompdf.php` で `'enable_javascript' => false` を維持し、直接 `new Dompdf` を生成するエクスポーター（`PdfService`, `SiteMapPdfExporterService`, `VisitorMapPdfExporterService`）でも明示的に `setIsJavascriptEnabled(false)` / `'isJavascriptEnabled' => false` を設定する。
  - フォントディレクトリ作成時は `mkdir($fontDir, 0755, true)` を使用し、`0777` / `0666` の指定・`@chmod` は行わない。
