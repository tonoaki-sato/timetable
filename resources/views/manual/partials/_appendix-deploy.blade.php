<!-- ========================================== -->
<!-- 付録2: 本番環境デプロイ・サーバー運用手順 (admin / operator 限定) -->
<!-- ========================================== -->
<section id="sec-deploy" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
        <div>
            <div class="flex items-center space-x-2 text-rose-600 font-bold text-xs uppercase tracking-wider mb-1">
                <span>Appendix 02</span>
                <span>•</span>
                <span>Production Deployment &amp; Operations</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">付録2 本番環境デプロイ・サーバー運用手順</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                さくらのレンタルサーバー（SSH＋ローカルビルド転送方式）への本番反映、DBバックアップ、パーミッション設定、デプロイ後確認、トラブル対処および緊急ロールバック手順をまとめています。
            </p>
        </div>
        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold shrink-0">
            🔒 管理者・オペレーター限定
        </span>
    </div>

    <!-- 注意バナー -->
    <div class="p-3.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-950 leading-relaxed">
        <div class="font-bold mb-1">⚠️ 記載プレースホルダについて</div>
        <p class="text-[11px] text-amber-900">
            セキュリティ保護のため、本マニュアルには実サーバーの認証情報・契約アカウント名・ホスト名は記載していません。実行時は各コマンド内の
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;契約ユーザー&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;ホスト名&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;デプロイ先ディレクトリ&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;DBユーザー&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;DB名&gt;</code>
            を実際の本番環境の値に置き換えてください。
        </p>
    </div>

    <!-- 0. 前提構成・資産の同期区分 -->
    <div class="space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">🖥️ 前提構成と資産の同期区分</h3>
        <p class="text-xs text-slate-600 leading-relaxed">
            本番環境は <strong>さくらのレンタルサーバー（PHP 8.3+ / MySQL 8.0 / Apache）</strong> を前提としています。フロントエンド（Vite）はローカル環境でビルドし、成果物 <code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">public/build/</code> のみを本番へ転送します。
        </p>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700 font-bold">
                    <tr>
                        <th class="px-3.5 py-2.5 text-left whitespace-nowrap">同期区分</th>
                        <th class="px-3.5 py-2.5 text-left">対象パス・資産</th>
                        <th class="px-3.5 py-2.5 text-left">反映方法・注意事項</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white text-slate-700">
                    <tr>
                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[11px]">Git 自動同期</span>
                        </td>
                        <td class="px-3.5 py-2.5 font-mono text-[11px]">
                            app/, config/, database/, resources/, routes/, scripts/sakura-db-backup.sh, scripts/sakura-harden-permissions.sh, public/maps/*.svg, resources/fonts/DroidSansFallbackFull.ttf
                        </td>
                        <td class="px-3.5 py-2.5 text-[11px]">
                            本番の <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">git pull origin main</code> で自動反映されます。白地図PDF生成も SVG に一本化済みのため、別途 JSON の手動転送は不要です。
                        </td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold text-[11px]">コマンド／転送反映</span>
                        </td>
                        <td class="px-3.5 py-2.5 font-mono text-[11px]">
                            vendor/, public/build/
                        </td>
                        <td class="px-3.5 py-2.5 text-[11px]">
                            <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">vendor/</code> は本番で <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">composer install</code>、<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">public/build/</code> はローカルでビルド後に rsync / scp / SFTP で転送します。
                        </td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[11px]">本番固有（上書き厳禁）</span>
                        </td>
                        <td class="px-3.5 py-2.5 font-mono text-[11px]">
                            .env, storage/app/private/*, storage/logs/
                        </td>
                        <td class="px-3.5 py-2.5 text-[11px]">
                            本番固有設定および UI からアップロードされたカスタム白地図・確定PDFスナップショットを保持しています。一括転送時に絶対に上書き・削除しないでください。
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 1. リリース前チェック（ローカル作業） -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">✅ 1. リリース前チェック（ローカル作業）</h3>
        <p class="text-xs text-slate-600 leading-relaxed">
            本番反映の前に、ローカル開発環境でコードスタイル・自動テスト・Vite ビルド・シーダー差分を確認し、リモートリポジトリへプッシュします。
        </p>

        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
            <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                <span class="font-mono text-slate-300">ローカル端末（プロジェクトルート）</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>vendor/bin/pint --dirty --format agent
php artisan test
npm run build
git status -s
git push origin main</code></pre>
        </div>

        <ul class="list-disc list-inside text-xs text-slate-600 space-y-1 pl-1">
            <li><code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">resources/js/</code>・<code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">resources/css/</code>・<code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">vite.config.js</code> を変更した場合は、必ず <code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">npm run build</code> で <code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">public/build/manifest.json</code> を最新化します。</li>
            <li>DBスキーマやマスターデータ変更を含むリリースでは、事前に本番DBおよびシーダーの差分を確認し、データ消失を防ぎます。</li>
        </ul>
    </div>

    <!-- 2. 通常デプロイ手順（さくら SSH + public/build/ 転送） -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">🚀 2. 通常デプロイ手順（さくら SSH ＋ public/build/ 転送）</h3>

        <div class="space-y-3">
            <!-- Step 1 -->
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">Step 1: メンテナンスモード開始（DB変更・大規模更新時のみ）</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>cd &lt;デプロイ先ディレクトリ&gt;
php artisan down --retry=60</code></pre>
            </div>

            <!-- Step 2 -->
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">Step 2: 本番 DB バックアップ取得（マイグレーション前は必須）</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>/usr/local/bin/php artisan db:backup --no-prune</code></pre>
            </div>
            <p class="text-[11px] text-slate-500 leading-relaxed">
                ※ 自動バックアップの設定・暗号化・世代管理・リストア詳細は <a href="#sec-backup" class="text-indigo-600 hover:underline font-bold">付録3 本番DB自動バックアップ・リストア運用手順</a> を参照してください。
            </p>

            <!-- Step 3 -->
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">Step 3: 最新コード取得（本番 SSH）</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>git rev-parse HEAD
git pull origin main</code></pre>
            </div>

            <!-- Step 4 -->
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">Step 4: Composer 依存更新（composer.lock 変更時）</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>composer install --no-dev --optimize-autoloader</code></pre>
            </div>

            <!-- Step 5 -->
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">Step 5: ローカルから public/build/ を転送（rsync / scp / SFTP）</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code># ローカル端末から実行（古いハッシュ付きアセットを削除しつつ同期）
rsync -avz --delete public/build/ &lt;契約ユーザー&gt;@&lt;ホスト名&gt;:&lt;デプロイ先ディレクトリ&gt;/public/build/</code></pre>
            </div>

            <!-- Step 6 -->
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">Step 6: マイグレーション実行（スキーマ変更時）</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>php artisan migrate --force</code></pre>
            </div>

            <!-- Step 7 -->
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">Step 7: キャッシュクリア＆再構築</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>php artisan optimize:clear &amp;&amp; rm -f storage/framework/views/*.php &amp;&amp; php artisan optimize</code></pre>
            </div>

            <!-- Step 8 -->
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">Step 8: メンテナンスモード解除</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>php artisan up</code></pre>
            </div>
        </div>

        <p class="text-[11px] text-slate-500 leading-relaxed">
            ※ Step 3 の <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">git rev-parse HEAD</code> の出力は、万一ロールバックが必要になった際の戻り先コミットハッシュとして控えておいてください。また、<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">scp -r</code> や SFTP で <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">public/build/</code> を差し替える場合も、転送先に古いファイルが残らないよう整理してください。
        </p>
    </div>

    <!-- 3. パーミッション設定（さくらのレンタルサーバー固有） -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">🛡️ 3. パーミッション設定（さくらのレンタルサーバー固有）</h3>
        <p class="text-xs text-slate-600 leading-relaxed">
            さくらのレンタルサーバーでは PHP/CGI が契約ユーザー自身で動作する一方、<code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">users</code> グループが他契約者と共有されます。そのため、<code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">.env</code> や <code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">storage/</code>・<code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">bootstrap/cache/</code> ではグループ・その他の閲覧／書込権限を遮断してください（<code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">0777</code> / <code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">0666</code> は絶対に使用禁止）。
        </p>

        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
            <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                <span class="font-bold text-slate-200">本番 SSH で実行（ファイル転送・キャッシュ生成後に確認）</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>sh scripts/sakura-harden-permissions.sh --confirm-production
/usr/local/bin/php artisan security:check-production
ls -la .env</code></pre>
        </div>

        <p class="text-[11px] text-slate-500">
            確認ポイント: <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">ls -la .env</code> の先頭が <code class="px-1 py-0.5 bg-slate-100 rounded font-mono font-bold">-rw-------</code> になっており、<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">security:check-production</code> で <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">FAIL=0</code> であること。
        </p>
    </div>

    <!-- 4. 本番 .env セキュリティチェックリスト -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">🔑 4. 本番 <code class="px-1.5 py-0.5 bg-slate-100 rounded font-mono text-sm">.env</code> セキュリティチェックリスト</h3>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700 font-bold">
                    <tr>
                        <th class="px-3.5 py-2.5 text-left whitespace-nowrap">環境変数</th>
                        <th class="px-3.5 py-2.5 text-left whitespace-nowrap">本番推奨値</th>
                        <th class="px-3.5 py-2.5 text-left">目的</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white text-slate-700">
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">APP_ENV</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">production</td>
                        <td class="px-3.5 py-2 text-[11px]">本番モード動作（シード時の安全ガード有効化）</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">APP_DEBUG</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">false</td>
                        <td class="px-3.5 py-2 text-[11px]">エラー発生時のスタックトレース・環境情報露出を防止</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">APP_URL</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">https://...</td>
                        <td class="px-3.5 py-2 text-[11px]">HTTPS スキームでの正規URL・QRコード生成</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">LOG_LEVEL</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">warning</td>
                        <td class="px-3.5 py-2 text-[11px]">不要な詳細ログの肥大化・情報混入を抑制</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">SESSION_ENCRYPT</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">true</td>
                        <td class="px-3.5 py-2 text-[11px]">保存セッションデータの暗号化</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">SESSION_SECURE_COOKIE</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">true</td>
                        <td class="px-3.5 py-2 text-[11px]">HTTPS 通信以外での Cookie 送出を遮断</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">SESSION_SAME_SITE</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">lax</td>
                        <td class="px-3.5 py-2 text-[11px]">クロスサイトリクエストからの Cookie 送出制御</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">APP_FORCE_HTTPS</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">true</td>
                        <td class="px-3.5 py-2 text-[11px]">HTTP アクセスを HTTPS へ強制リダイレクトし、生成 URL・QR を https:// に統一</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">APP_TRUST_SAKURA_SSL_PROXY</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">true</td>
                        <td class="px-3.5 py-2 text-[11px]">さくらの SNI SSL（X-Sakura-Forwarded-For）を HTTPS と正しく認識しリダイレクトループを防止</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">SELF_REGISTRATION_MAX_WINDOW_DAYS</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">30</td>
                        <td class="px-3.5 py-2 text-[11px]">Web セルフ登録（/join）有効化時に許容する最大受付日数</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">SECURITY_LOG_MASKING</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">true</td>
                        <td class="px-3.5 py-2 text-[11px]">アプリログ出力時に /my/shift/* トークン・機微キーを自動マスク</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="text-[11px] text-slate-600 leading-relaxed">
            ※ 運用確認：ボランティア募集期間外は「スタッフ名簿（/staff）」で <strong>Webセルフ登録（/join）</strong> を必ず OFF にしてください。有効化時は閉じ忘れ防止のため終了日時（最大30日）の指定が必須です。
        </p>
    </div>

    <!-- 4.5 本番セキュリティ運用（トークン一括ローテーション・ログマスク・/join 自動停止・実データ分離） -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">🔐 本番セキュリティ運用（トークンローテーション・ログマスク・/join 自動停止）</h3>
        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
            <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                <span class="font-bold text-slate-200">1) 既存 access_token 一括ローテーション（初回切替時は --silent-reissue 推奨）</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>/usr/local/bin/php artisan db:backup --no-prune
/usr/local/bin/php artisan staff:rotate-tokens --dry-run
/usr/local/bin/php artisan staff:rotate-tokens --silent-reissue --force</code></pre>
        </div>
        <p class="text-[11px] text-slate-600 leading-relaxed">
            ※ ローテーション後は旧 QR コード・マイシフト URL が即時 404 となります。名札 PDF（<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">staff_cards</code>）の確定スナップショットが残っている場合は再生成・差し替えを行ってください。
        </p>

        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
            <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                <span class="font-bold text-slate-200">2) 外部共有前のアクセスログ洗浄（/my/shift/* トークン・メールアドレスのマスク）</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>/usr/local/bin/php artisan security:sanitize-log &lt;アクセスログパス&gt; --output=/home/&lt;契約ユーザー&gt;/backups/sanitized_access.log --mask-emails</code></pre>
        </div>

        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
            <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                <span class="font-bold text-slate-200">3) /join 期限切れ自動停止（さくらの日次 CRON 登録推奨）</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>/usr/local/bin/php &lt;デプロイ先ディレクトリ&gt;/artisan feature:close-expired --silent-on-success</code></pre>
        </div>

        <p class="text-[11px] text-slate-600 leading-relaxed">
            ※ <strong>実データ分離方針</strong>: Git 追跡下の <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">database/seeders/*</code> には匿名サンプルデータのみを保持します。実在データの保全・別環境移行は <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">db:backup</code>（暗号化バックアップ）＋ <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">db:backup-decrypt</code> を使用してください。過去の Git コミット履歴に残る旧トークン・実データの浄化（<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">git filter-repo</code>）は別タスクで実施します。
        </p>
    </div>

    <!-- 5. デプロイ後スモークテスト -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">🔍 5. デプロイ後スモークテスト</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="font-bold text-slate-900">✅ 画面・アセット・認証確認</div>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-1">
                    <li>ログイン画面・ダッシュボードが正常に表示されること</li>
                    <li>ブラウザ開発者ツールで Vite CSS/JS の 404・CSP違反が出ていないこと</li>
                    <li>主要一覧画面・帳票センターがエラーなく開くこと</li>
                </ul>
            </div>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="font-bold text-slate-900">✅ 白地図・PDF・ログ確認</div>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-1">
                    <li>ブース・設備配置図の<strong>エディタ表示</strong>と<strong>PDFダウンロード</strong>の両方で最新SVG・日本語文字・手洗い設備件数が表示されること</li>
                    <li><code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">storage/logs/laravel.log</code> に新規エラーが記録されていないこと</li>
                    <li>旧 <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">storage/app/site_map_base_20260927.json</code> が残っている場合は参照されないため削除して整理可</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- 6. トラブル対処＆緊急ロールバック -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">🧯 6. トラブル対処＆緊急ロールバック</h3>
            <button type="button"
                data-action="toggle-accordions"
                data-target="#manual-deploy-accordions"
                data-state="closed"
                class="inline-flex items-center space-x-1 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-xl text-xs font-bold transition shadow-2xs cursor-pointer shrink-0 print:hidden">
                <span data-icon>🔽</span>
                <span data-label>すべて開く</span>
            </button>
        </div>

        <div id="manual-deploy-accordions" data-searchable-accordions class="space-y-3">
            <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs transition">
                <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                    <span>"Unable to locate file in Vite manifest" が表示される</span>
                    <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
                </summary>
                <p class="mt-2.5 text-slate-600 leading-relaxed text-[11px] border-t border-slate-200 pt-2.5">
                    ローカルで <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">npm run build</code> を再実行し、生成された <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">public/build/</code>（特に <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">manifest.json</code> と <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">assets/</code>）を本番へ再同期してください。完了後に <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">php artisan optimize:clear</code> とパーミッション確認（<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">public/</code>: 0755/0644）を実施します。
                </p>
            </details>

            <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs transition">
                <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                    <span>Blade の変更が画面に反映されない／touch() エラーが発生する</span>
                    <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
                </summary>
                <p class="mt-2.5 text-slate-600 leading-relaxed text-[11px] border-t border-slate-200 pt-2.5">
                    <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">php artisan view:clear &amp;&amp; rm -f storage/framework/views/*.php</code> でコンパイル済みビューを完全削除し、<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">storage/</code> 配下のパーミッション（ディレクトリ 0700 / ファイル 0600）を再適用してください。
                </p>
            </details>

            <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs transition">
                <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                    <span>500 エラーが発生する／.env の変更が反映されない</span>
                    <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
                </summary>
                <p class="mt-2.5 text-slate-600 leading-relaxed text-[11px] border-t border-slate-200 pt-2.5">
                    設定キャッシュが古い可能性があります。<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">php artisan config:clear &amp;&amp; php artisan optimize</code> を実行し、<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">storage/logs/laravel.log</code> の末尾（例: <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">tail -n 100 storage/logs/laravel.log</code>）で原因を確認してください。
                </p>
            </details>

            <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs transition">
                <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                    <span>PDF の日本語が文字化け（豆腐化）する</span>
                    <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
                </summary>
                <p class="mt-2.5 text-slate-600 leading-relaxed text-[11px] border-t border-slate-200 pt-2.5">
                    <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">resources/fonts/DroidSansFallbackFull.ttf</code> が本番に存在すること、およびフォントキャッシュ先 <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">storage/fonts/</code> が書き込み可能（ディレクトリ 0700 / ファイル 0600）であることを確認してください。
                </p>
            </details>
        </div>

        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-rose-900/60">
            <div class="flex items-center justify-between px-3.5 py-2 bg-rose-950/80 border-b border-rose-900/60 text-[11px]">
                <span class="font-bold text-rose-100">緊急ロールバック手順（切り戻しフロー）</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-rose-800 hover:bg-rose-700 text-white font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code># 1. メンテナンスモード開始
php artisan down --retry=60

# 2. 直前の正常コミットへ戻す（git checkout &lt;旧コミットハッシュ&gt; または git revert）
git checkout &lt;旧コミットハッシュ&gt;

# 3. 依存パッケージと旧版の public/build/ を復元
composer install --no-dev --optimize-autoloader
# ローカルで旧コミットの npm run build を実行し、public/build/ を本番へ再転送

# 4. スキーマ変更を伴う場合のみ DB バックアップをリストア（暗号化時は db:backup-decrypt で復号後）
# 詳細は「付録3 本番DB自動バックアップ・リストア運用手順」を参照
/usr/local/bin/php artisan db:backup-decrypt /home/&lt;契約ユーザー&gt;/backups/db/daily/&lt;対象ファイル&gt;.sql.gz.enc --output=/home/&lt;契約ユーザー&gt;/backups/restore_tmp.sql.gz
gzip -dc /home/&lt;契約ユーザー&gt;/backups/restore_tmp.sql.gz | /usr/local/bin/mysql --defaults-extra-file="$CNF" --default-character-set=utf8mb4 &lt;DB名&gt;

# 5. キャッシュ再構築＆メンテナンス解除
php artisan optimize:clear &amp;&amp; rm -f storage/framework/views/*.php &amp;&amp; php artisan optimize
php artisan up</code></pre>
        </div>
    </div>
</section>
