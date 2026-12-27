<!-- ========================================== -->
<!-- 第1章: システム概要・画面構成・権限・共通機能 -->
<!-- ========================================== -->
<section id="sec-overview" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div>
        <div class="flex items-center space-x-2 text-indigo-600 font-bold text-xs uppercase tracking-wider mb-1">
            <span>Chapter 01</span>
            <span>•</span>
            <span>Overview, Roles &amp; Workspace Layout</span>
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">第1章 システム概要・画面構成・権限・共通機能</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
            本システムは、まつりの年間準備・運行タイムテーブル・人員配置・ござ市出店管理・会場図面・来場者マップ・資機材管理・帳票確定アーカイブまでを一元管理する統合Webプラットフォームです。
        </p>
    </div>

    <!-- 1.1 システム権限（3ロール） -->
    <div class="space-y-3">
        <h3 class="text-base font-bold text-slate-900 flex items-center space-x-2">
            <span>🔐</span>
            <span>利用アカウントの3ロール権限と現場役割</span>
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            @foreach($userRoles as $role)
                @php
                    $cardClass = match ($role) {
                        \App\Enums\UserRole::Admin => 'bg-purple-50/70 border-purple-200 text-purple-950',
                        \App\Enums\UserRole::Operator => 'bg-indigo-50/70 border-indigo-200 text-indigo-950',
                        \App\Enums\UserRole::Viewer => 'bg-slate-50 border-slate-200 text-slate-900',
                    };
                    $badgeClass = match ($role) {
                        \App\Enums\UserRole::Admin => 'bg-purple-600 text-white',
                        \App\Enums\UserRole::Operator => 'bg-indigo-600 text-white',
                        \App\Enums\UserRole::Viewer => 'bg-slate-600 text-white',
                    };
                    $roleDesc = match ($role) {
                        \App\Enums\UserRole::Admin => '実行委員長・システム責任者向け。全データの編集、ユーザー管理、開催回次/運行日程の作成、確定スナップショットのロック・削除まで全権限を保持します。',
                        \App\Enums\UserRole::Operator => '本部当番・実務担当向け。日々の予定・タスク・人員配置・ござ市審査/受付・図面編集・スナップショット保存などの実務操作を行えます。',
                        \App\Enums\UserRole::Viewer => '幹事・関係機関等の閲覧専用アカウント。編集操作はできません。また、個人情報を含むござ市帳票・確定スナップショットのダウンロードは制限されます。',
                    };
                @endphp
                <div class="p-4 border rounded-2xl space-y-2 {{ $cardClass }}">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $badgeClass }}">{{ $role->label() }}</span>
                        <span class="font-mono text-[10px] opacity-70">{{ $role->value }}</span>
                    </div>
                    <p class="text-[11px] leading-relaxed opacity-90">{{ $roleDesc }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 bg-amber-50/80 border border-amber-200 rounded-xl space-y-1">
                <div class="font-bold text-amber-950 flex items-center space-x-1.5">
                    <span>👑 班長 (担当班主担当)</span>
                    <span class="text-[10px] font-mono bg-white px-1.5 py-0.2 rounded border border-amber-200">トークン認証</span>
                </div>
                <p class="text-[11px] text-amber-900 leading-relaxed">
                    アカウント不要。名札QRから専用マイシフト内の「班長コンソール」を開き、自班メンバー確認・点呼表PDFダウンロード・管轄子班の状況確認・本部への人員応援/機材申請を行えます。
                </p>
            </div>
            <div class="p-3.5 bg-emerald-50/80 border border-emerald-200 rounded-xl space-y-1">
                <div class="font-bold text-emerald-950 flex items-center space-x-1.5">
                    <span>🧑‍🤝‍🧑 現場スタッフ・ボランティア</span>
                    <span class="text-[10px] font-mono bg-white px-1.5 py-0.2 rounded border border-emerald-200">トークン認証</span>
                </div>
                <p class="text-[11px] text-emerald-900 leading-relaxed">
                    アカウント不要。名札QRをスマホカメラで読むだけで自身の受付状況・集合場所・担当班の業務タイムライン（NOW &amp; NEXT）を確認できます。
                </p>
            </div>
        </div>
    </div>

    <!-- 1.2 画面レイアウトと基本操作 -->
    <div class="p-5 bg-slate-50 border border-slate-200 rounded-2xl space-y-3 text-xs">
        <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-1.5">
            <span>🧭</span>
            <span>基本の画面構成（2ペインレイアウト &amp; キーボードショートカット）</span>
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="p-3 bg-white border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">1. 左スリムサイドバー</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">4ワークスペース（ホーム・司令塔／運行・人員・資機材／ござ市・会場／マスター・設定）を常設。キーボードの <code class="font-mono bg-slate-100 px-1 rounded">[</code> キーまたは左上の☰ボタンでアイコン幅へ折りたたみでき、白地図等の作業領域を広く使えます。</p>
            </div>
            <div class="p-3 bg-white border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">2. 上部グローバルコンテキストバー</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">画面中央で「対象開催回次」と「<strong>📋 準備</strong>／<strong>🟢 当日</strong>」運用モードを切り替えられます。切り替えた内容はダッシュボード表示、各一覧の初期回次、モバイル下部タブへ即時反映されます。</p>
            </div>
            <div class="p-3 bg-white border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">3. 右上ユーティリティバー</div>
                <p class="text-[11px] text-slate-600 leading-relaxed"><strong>🔍 横断検索</strong>（<code class="font-mono bg-slate-100 px-1 rounded">Ctrl+K</code> / <code class="font-mono bg-slate-100 px-1 rounded">Cmd+K</code>）、<strong>🔔 現場要請通知ベル</strong>、<strong>❓ ヘルプメニュー</strong>（本マニュアル・幹事会プレゼン・セルフ登録フォーム）、プロフィール、ログアウトが集約されています。</p>
            </div>
        </div>
    </div>

    <!-- 1.3 ログイン画面と幹事会プレゼン -->
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-center">
        <div class="lg:col-span-3">
            @include('manual.partials._screenshot', [
                'image' => '01_login.png',
                'alt' => 'システムログイン画面の最新UIキャプチャ',
                'caption' => 'ログイン画面 (/login)',
                'windowTitle' => '【実画面】ログイン画面 (/login)',
            ])
        </div>
        <div class="lg:col-span-2 space-y-3 text-xs">
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-slate-900">🔑 ログイン手順</h4>
                <ol class="list-decimal list-inside space-y-1 text-slate-600 leading-relaxed">
                    <li>登録済みのメールアドレスとパスワードを入力します。</li>
                    <li>ログイン後は本部ダッシュボードへ自動遷移します。</li>
                    <li>共有PCで利用した場合は、作業終了時に右上の「🚪 ログアウト」を実行してください。</li>
                </ol>
            </div>
            <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-indigo-950 flex items-center justify-between">
                    <span>📽️ 幹事会プレゼン・合意形成スライド</span>
                    <a href="{{ route('presentation.index') }}" class="font-mono text-[10px] text-indigo-600 hover:underline">/presentation ↗</a>
                </h4>
                <p class="text-[11px] text-indigo-900 leading-relaxed">
                    実行委員会や幹事会でのシステム説明・合意形成に使えるフルスクリーンスライドを内蔵しています。左右矢印キーでページ送りでき、本マニュアルの最新画面キャプチャとも連動しています。
                </p>
            </div>
        </div>
    </div>
</section>
