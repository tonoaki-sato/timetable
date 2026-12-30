<!-- ========================================== -->
<!-- 付録3: 本番DB自動バックアップ・リストア運用手順 (admin / operator 限定) -->
<!-- ========================================== -->
<section id="sec-backup" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
        <div>
            <div class="flex items-center space-x-2 text-rose-600 font-bold text-xs uppercase tracking-wider mb-1">
                <span>Appendix 03</span>
                <span>•</span>
                <span>Database Backup &amp; Restore</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">付録3 本番DB自動バックアップ・リストア運用手順</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                さくらのレンタルサーバー（スタンダードプラン / FreeBSD）での日次自動バックアップの仕様、環境変数設定、CRON登録、整合性検証、通常・緊急リストア手順およびトラブル対処をまとめています。
            </p>
        </div>
        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold shrink-0">
            🔒 管理者・オペレーター限定
        </span>
    </div>

    <!-- 注意バナー -->
    <div class="p-3.5 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-950 leading-relaxed space-y-1.5">
        <div class="font-bold">⚠️ プレースホルダと暗号化鍵の保管に関する注意</div>
        <p class="text-[11px] text-amber-900">
            セキュリティ保護のため、本マニュアルには実サーバーのアカウント名・ホスト名・認証情報は記載していません。コマンド内の
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;契約ユーザー&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;デプロイ先ディレクトリ&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;DBホスト名&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;DBユーザー&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;DB名&gt;</code>
            <code class="px-1 py-0.5 bg-white border border-amber-200 rounded font-mono text-[10px]">&lt;対象ファイル&gt;</code>
            は実際の本番値へ置き換えてください。
        </p>
        <p class="text-[11px] text-rose-900 font-semibold">
            暗号化鍵（<code class="px-1 py-0.5 bg-white border border-rose-200 rounded font-mono text-[10px]">DB_BACKUP_ENCRYPTION_KEY</code>）を紛失すると暗号化済みバックアップ（<code class="px-1 py-0.5 bg-white border border-rose-200 rounded font-mono text-[10px]">.sql.gz.enc</code>）は一切復号できません。必ず本番 <code class="px-1 py-0.5 bg-white border border-rose-200 rounded font-mono text-[10px]">.env</code> とは別の安全な場所（パスワードマネージャー等）にも控えを保管してください。
        </p>
    </div>

    <!-- 1. 仕様・全体構成と安全性設計 -->
    <div class="space-y-4">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">🏗️ 1. 仕様・全体構成と安全性設計</h3>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700 font-bold">
                    <tr>
                        <th class="px-3.5 py-2.5 text-left whitespace-nowrap">構成要素</th>
                        <th class="px-3.5 py-2.5 text-left">パス / コマンド</th>
                        <th class="px-3.5 py-2.5 text-left">役割</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white text-slate-700">
                    <tr>
                        <td class="px-3.5 py-2 font-bold whitespace-nowrap">CRON ラッパー</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">scripts/sakura-db-backup.sh</td>
                        <td class="px-3.5 py-2 text-[11px]">POSIX <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">/bin/sh</code>・<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">umask 077</code>・<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">PATH</code> 明示・サイレント実行</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-bold whitespace-nowrap">バックアップ実行</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">php artisan db:backup</td>
                        <td class="px-3.5 py-2 text-[11px]">排他ロック・ダンプ・gzip 圧縮・任意暗号化・SHA-256 生成・世代管理</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-bold whitespace-nowrap">検証・復号</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">php artisan db:backup-decrypt</td>
                        <td class="px-3.5 py-2 text-[11px]"><code class="px-1 py-0.5 bg-slate-100 rounded font-mono">.sha256</code> 整合性検証・復号・gzip 展開チェック</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-bold whitespace-nowrap">設定ファイル</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">config/backup.php</td>
                        <td class="px-3.5 py-2 text-[11px]"><code class="px-1 py-0.5 bg-slate-100 rounded font-mono">DB_BACKUP_*</code> 環境変数を一元参照</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-bold whitespace-nowrap">専用ログ</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">storage/logs/db-backup-YYYY-MM-DD.log</td>
                        <td class="px-3.5 py-2 text-[11px]"><code class="px-1 py-0.5 bg-slate-100 rounded font-mono">backup</code> チャネル（日次 30 日保持・権限 <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">0600</code>）</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="font-bold text-slate-900">🔐 認証情報保護・ダンプ整合性</div>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-1">
                    <li>コマンド引数や環境変数にパスワードを出さず、<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">0600</code> の一時 <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--defaults-extra-file</code> を生成し、終了後にゼロ上書きして削除</li>
                    <li><code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">mysqldump</code> へ <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--no-tablespaces</code>・<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--single-transaction</code>・<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--quick</code>・<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--hex-blob</code> を標準付与</li>
                    <li><code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--help</code> から <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--column-statistics=0</code> / <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--set-gtid-purged=OFF</code> の対応有無を自動判定</li>
                    <li>終了コード・非 0 バイト・末尾 <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">-- Dump completed</code> マーカーを自動検証</li>
                </ul>
            </div>

            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="font-bold text-slate-900">🛡️ 権限隔離・排他制御・アトミック配置</div>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-1">
                    <li>共有 <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">users</code> グループからの隔離を徹底し、ディレクトリは <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">0700</code>、ファイル・チェックサム・一時ファイル・ログは <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">0600</code></li>
                    <li>ラッパー側で <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">umask 077</code> を適用</li>
                    <li><code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">.backup.lock</code> の <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">flock</code> 排他ロックで多重起動を防止</li>
                    <li><code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">.tmp/</code> で生成・検証完了後に <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">daily/</code> へアトミック配置し、成功後のみ古い世代を削除</li>
                </ul>
            </div>

            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="font-bold text-slate-900">🗂️ 世代管理と保存ディレクトリ構成</div>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-1">
                    <li>日次（<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">daily/</code>）: 既定 <strong>30 日間</strong>保持</li>
                    <li>月次（<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">monthly/</code>）: 既定 <strong>12 ヶ月間</strong>保持（毎月 1 日、または当月分未作成時の実行で自動補完）</li>
                    <li>本体ファイルと同名の <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">.sha256</code> チェックサムをペア管理（削除時もペアで削除）</li>
                    <li>安全弁として最新 1 世代および今回作成したバックアップは期限超過でも削除しない</li>
                </ul>
            </div>

            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="font-bold text-slate-900">🔒 暗号化フォーマット（任意・OpenSSL 互換）</div>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-1">
                    <li><code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">DB_BACKUP_ENCRYPTION_KEY</code> 未設定時は gzip 圧縮のみ（<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">.sql.gz</code>）</li>
                    <li>設定時は <strong>AES-256-CBC</strong> で暗号化（<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">.sql.gz.enc</code>）</li>
                    <li><code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">Salted__</code> ヘッダ＋8バイト乱数 salt＋<strong>PBKDF2-HMAC-SHA256（100,000 回反復）</strong></li>
                    <li>Laravel アプリが起動できない緊急時でも標準 <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">openssl</code> CLI 単体で復号可能</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- 2. 本番 .env 設定と暗号化鍵の生成 -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">🔑 2. 本番 <code class="px-1.5 py-0.5 bg-slate-100 rounded font-mono text-sm">.env</code> 設定と暗号化鍵の生成</h3>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700 font-bold">
                    <tr>
                        <th class="px-3.5 py-2.5 text-left whitespace-nowrap">環境変数</th>
                        <th class="px-3.5 py-2.5 text-left whitespace-nowrap">推奨・既定値</th>
                        <th class="px-3.5 py-2.5 text-left">説明</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white text-slate-700">
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">DB_BACKUP_CONNECTION</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">mysql</td>
                        <td class="px-3.5 py-2 text-[11px]">対象 DB 接続名（省略時は <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">DB_CONNECTION</code>）</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">DB_BACKUP_PATH</td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-emerald-700 font-bold">/home/&lt;契約ユーザー&gt;/backups/db</td>
                        <td class="px-3.5 py-2 text-[11px]">アプリ更新時の誤削除を避けるためホーム直下の非公開領域を推奨</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">DB_BACKUP_RETENTION_DAILY_DAYS</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">30</td>
                        <td class="px-3.5 py-2 text-[11px]">日次バックアップの保持日数</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">DB_BACKUP_RETENTION_MONTHLY_MONTHS</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">12</td>
                        <td class="px-3.5 py-2 text-[11px]">月次バックアップの保持月数</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">DB_BACKUP_ENCRYPTION_KEY</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">&lt;ランダム生成文字列&gt;</td>
                        <td class="px-3.5 py-2 text-[11px]">設定時のみ AES-256-CBC 暗号化（空時は非暗号化 <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">.sql.gz</code>）</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">DB_BACKUP_MYSQLDUMP_BINARY</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">/usr/local/bin/mysqldump</td>
                        <td class="px-3.5 py-2 text-[11px]">未設定時も <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">/usr/local/bin</code> → <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">/usr/bin</code> で自動検出</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">DB_BACKUP_TIMEOUT</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">300</td>
                        <td class="px-3.5 py-2 text-[11px]"><code class="px-1 py-0.5 bg-slate-100 rounded font-mono">mysqldump</code> 実行タイムアウト秒数</td>
                    </tr>
                    <tr>
                        <td class="px-3.5 py-2 font-mono text-[11px] font-bold">DB_BACKUP_GZIP_LEVEL</td>
                        <td class="px-3.5 py-2 font-mono text-[11px]">6</td>
                        <td class="px-3.5 py-2 text-[11px]">gzip 圧縮レベル（1〜9）</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
            <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                <span class="font-bold text-slate-200">暗号化鍵（DB_BACKUP_ENCRYPTION_KEY）の生成</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>openssl rand -base64 32</code></pre>
        </div>
    </div>

    <!-- 3. 初回セットアップ＆手動疎通確認 -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">⚙️ 3. 初回セットアップ＆手動疎通確認（SSH）</h3>

        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
            <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                <span class="font-bold text-slate-200">本番 SSH で実行</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code># 1. 保存先ディレクトリ作成・権限保護
mkdir -p /home/&lt;契約ユーザー&gt;/backups/db
chmod 700 /home/&lt;契約ユーザー&gt;/backups /home/&lt;契約ユーザー&gt;/backups/db

# 2. ラッパーと .env の権限設定
cd &lt;デプロイ先ディレクトリ&gt;
chmod 700 scripts/sakura-db-backup.sh
chmod 600 .env

# 3. 初回手動バックアップ（--monthly で月次も作成）
/usr/local/bin/php artisan db:backup --monthly

# 4. パーミッション確認（ディレクトリ drwx------ / ファイル -rw-------）
ls -la /home/&lt;契約ユーザー&gt;/backups/db/daily /home/&lt;契約ユーザー&gt;/backups/db/monthly

# 5. 非破壊での整合性・復号検証
/usr/local/bin/php artisan db:backup-decrypt /home/&lt;契約ユーザー&gt;/backups/db/daily/&lt;対象ファイル&gt; --verify-only

# 6. ラッパー経由のサイレント実行確認（正常時は無出力・終了コード 0）
/bin/sh &lt;デプロイ先ディレクトリ&gt;/scripts/sakura-db-backup.sh
echo "exit=$?"</code></pre>
        </div>

        <p class="text-[11px] text-slate-500 leading-relaxed">
            ※ 本番で設定キャッシュ（<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">config:cache</code>）を利用している場合は、<code class="px-1 py-0.5 bg-slate-100 rounded font-mono">.env</code> 編集後に必ず <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">/usr/local/bin/php artisan config:cache</code> を再実行してください。
        </p>
    </div>

    <!-- 4. CRON 設定と監視 -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">⏰ 4. さくらのサーバコントロールパネル CRON 設定と監視</h3>

        <ol class="list-decimal list-inside text-xs text-slate-700 space-y-1.5 pl-1">
            <li>さくらのサーバコントロールパネル → 「Webサイト／データ」→「CRONの設定」→「スケジュール追加」を開く。</li>
            <li>推奨スケジュール（<strong>毎日 03:30</strong>）：分 <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">30</code> ／ 時 <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">3</code> ／ 日 <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">*</code> ／ 月 <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">*</code> ／ 曜日 <code class="px-1 py-0.5 bg-slate-100 rounded font-mono">*</code></li>
            <li>実行コマンドに以下を登録して保存する：</li>
        </ol>

        <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
            <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                <span class="font-bold text-slate-200">CRON 実行コマンド</span>
                <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                    class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                    📋 コピー
                </button>
            </div>
            <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>/bin/sh &lt;デプロイ先ディレクトリ&gt;/scripts/sakura-db-backup.sh</code></pre>
        </div>

        <ul class="list-disc list-inside text-xs text-slate-600 space-y-1 pl-1">
            <li><strong>通知ポリシー</strong>：<code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">--silent-on-success</code> により正常時は標準出力・標準エラーとも 0 バイトのため毎朝のメールは飛びません。異常発生時のみ <code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">[db:backup ERROR] ...</code> が標準エラーへ出力され、さくら CRON のエラー通知メールが届きます。</li>
            <li><strong>翌朝の確認</strong>：<code class="px-1 py-0.5 bg-slate-100 rounded font-mono text-[11px]">storage/logs/db-backup-YYYY-MM-DD.log</code> に成功ログが記録されていることを確認してください。</li>
        </ul>
    </div>

    <!-- 5. 定期検証＆リストア手順 -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">♻️ 5. 定期検証＆リストア手順（通常・緊急 OpenSSL 両対応）</h3>

        <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-950 space-y-1">
            <div class="font-bold">リストア前チェックリスト（必須）</div>
            <ol class="list-decimal list-inside text-[11px] text-rose-900 space-y-0.5">
                <li>現行の本番 DB を <code class="px-1 py-0.5 bg-white border border-rose-200 rounded font-mono">/usr/local/bin/php artisan db:backup --no-prune</code> で事前退避する。</li>
                <li><code class="px-1 py-0.5 bg-white border border-rose-200 rounded font-mono">/usr/local/bin/php artisan down --retry=60</code> でメンテナンスモードへ切り替える。</li>
                <li>対象バックアップファイルの <code class="px-1 py-0.5 bg-white border border-rose-200 rounded font-mono">.sha256</code> チェックサム一致を確認してから復号・投入する。</li>
            </ol>
        </div>

        <div class="space-y-3">
            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">方法 A（通常時・Artisan 経由）: 検証・復号</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code># 定期検証（書き出しなし）
/usr/local/bin/php artisan db:backup-decrypt /home/&lt;契約ユーザー&gt;/backups/db/monthly/&lt;対象ファイル&gt; --verify-only

# 暗号化ファイル (.sql.gz.enc) の復号
/usr/local/bin/php artisan db:backup-decrypt \
    /home/&lt;契約ユーザー&gt;/backups/db/daily/&lt;対象ファイル&gt;.sql.gz.enc \
    --output=/home/&lt;契約ユーザー&gt;/backups/restore_tmp.sql.gz</code></pre>
            </div>

            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">方法 B（アプリ破損時の緊急復号）: OpenSSL CLI 単体</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code># 1. チェックサム確認
cd /home/&lt;契約ユーザー&gt;/backups/db/daily
cat &lt;対象ファイル&gt;.sql.gz.enc.sha256
openssl dgst -sha256 &lt;対象ファイル&gt;.sql.gz.enc

# 2. コマンド履歴に鍵を残さず環境変数経由で復号
read -r -s DB_BACKUP_ENCRYPTION_KEY
export DB_BACKUP_ENCRYPTION_KEY
openssl enc -d -aes-256-cbc -pbkdf2 -iter 100000 -md sha256 \
    -in &lt;対象ファイル&gt;.sql.gz.enc \
    -out /home/&lt;契約ユーザー&gt;/backups/restore_tmp.sql.gz \
    -pass env:DB_BACKUP_ENCRYPTION_KEY
unset DB_BACKUP_ENCRYPTION_KEY
chmod 600 /home/&lt;契約ユーザー&gt;/backups/restore_tmp.sql.gz

# 3. gzip 整合性確認
gzip -t /home/&lt;契約ユーザー&gt;/backups/restore_tmp.sql.gz</code></pre>
            </div>

            <div data-command-block class="bg-slate-900 text-slate-100 rounded-xl overflow-hidden border border-slate-800">
                <div class="flex items-center justify-between px-3.5 py-2 bg-slate-800/80 border-b border-slate-700 text-[11px]">
                    <span class="font-bold text-slate-200">MySQL 安全インポート &amp; 復旧確認（非暗号化 .sql.gz もここから）</span>
                    <button type="button" data-action="copy-command" data-default-label="📋 コピー"
                        class="px-2 py-0.5 rounded-md bg-slate-700 hover:bg-slate-600 text-slate-100 font-bold transition cursor-pointer print:hidden">
                        📋 コピー
                    </button>
                </div>
                <pre class="p-3.5 overflow-x-auto text-[11px] sm:text-xs font-mono leading-relaxed"><code>umask 077
CNF=$(mktemp /home/&lt;契約ユーザー&gt;/backups/.restore_cnf.XXXXXX)
cat &lt;&lt;'EOF' &gt; "$CNF"
[client]
host=&lt;DBホスト名&gt;
port=3306
user=&lt;DBユーザー&gt;
password="&lt;DBパスワード&gt;"
EOF
chmod 600 "$CNF"

gzip -dc /home/&lt;契約ユーザー&gt;/backups/restore_tmp.sql.gz \
    | /usr/local/bin/mysql --defaults-extra-file="$CNF" --default-character-set=utf8mb4 &lt;DB名&gt;

# 一時認証ファイルと復号済みファイルを必ず削除
rm -f "$CNF" /home/&lt;契約ユーザー&gt;/backups/restore_tmp.sql.gz

# キャッシュクリア＆メンテナンス解除
cd &lt;デプロイ先ディレクトリ&gt;
/usr/local/bin/php artisan cache:clear &amp;&amp; /usr/local/bin/php artisan view:clear &amp;&amp; /usr/local/bin/php artisan up</code></pre>
            </div>
        </div>
    </div>

    <!-- 6. トラブル対処 -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">🧯 6. バックアップ・リストア時のトラブル対処</h3>
            <button type="button"
                data-action="toggle-accordions"
                data-target="#manual-backup-accordions"
                data-state="closed"
                class="inline-flex items-center space-x-1 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-xl text-xs font-bold transition shadow-2xs cursor-pointer shrink-0 print:hidden">
                <span data-icon>🔽</span>
                <span data-label>すべて開く</span>
            </button>
        </div>

        <div id="manual-backup-accordions" data-searchable-accordions class="space-y-3">
            <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs transition">
                <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                    <span>Error: php binary not found. が出る</span>
                    <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
                </summary>
                <p class="mt-2.5 text-slate-600 leading-relaxed text-[11px] border-t border-slate-200 pt-2.5">
                    コントロールパネルで PHP パスを確認し、CRON コマンドを <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">PHP_BIN=/usr/local/bin/php /bin/sh &lt;デプロイ先ディレクトリ&gt;/scripts/sakura-db-backup.sh</code> のように明示指定してください。
                </p>
            </details>

            <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs transition">
                <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                    <span>mysqldump が終了コード付きで失敗する／PROCESS 権限エラー</span>
                    <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
                </summary>
                <p class="mt-2.5 text-slate-600 leading-relaxed text-[11px] border-t border-slate-200 pt-2.5">
                    <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">.env</code> の DB 接続情報と <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">DB_BACKUP_MYSQLDUMP_BINARY=/usr/local/bin/mysqldump</code> を確認し、<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">storage/logs/db-backup-*.log</code> の詳細を確認してください（<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">--no-tablespaces</code> は標準付与済みです）。
                </p>
            </details>

            <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs transition">
                <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                    <span>「別の DB バックアップ処理が既に実行中」で中断する</span>
                    <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
                </summary>
                <p class="mt-2.5 text-slate-600 leading-relaxed text-[11px] border-t border-slate-200 pt-2.5">
                    手動実行と CRON の重複が考えられます。<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">ps aux | grep db:backup</code> で稼働中プロセスがないことを確認後に再実行してください（<code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">.backup.lock</code> は <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">flock</code> 方式のためプロセス終了時に自動解放されます）。
                </p>
            </details>

            <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs transition">
                <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                    <span>SHA-256 チェックサムが一致しない／ディスク容量が逼迫している</span>
                    <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
                </summary>
                <p class="mt-2.5 text-slate-600 leading-relaxed text-[11px] border-t border-slate-200 pt-2.5">
                    チェックサム不一致は破損の可能性があるため、別世代（前日分や <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">monthly/</code>）で検証してください。容量逼迫時は <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">du -sh /home/&lt;契約ユーザー&gt;/backups/db/*</code> を確認し、必要に応じて <code class="px-1 py-0.5 bg-white border border-slate-200 rounded font-mono">DB_BACKUP_RETENTION_DAILY_DAYS</code> を調整してください。
                </p>
            </details>
        </div>
    </div>
</section>
