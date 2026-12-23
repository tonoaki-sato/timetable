<!-- ========================================== -->
<!-- 第2章: ホーム・司令塔（ダッシュボード・カレンダー・帳票センター） -->
<!-- ========================================== -->
<section id="sec-home-command" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div>
        <div class="flex items-center space-x-2 text-indigo-600 font-bold text-xs uppercase tracking-wider mb-1">
            <span>Chapter 02</span>
            <span>•</span>
            <span>Home, Command Center &amp; PDF Reports</span>
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">第2章 ホーム・司令塔（ダッシュボード・カレンダー・帳票センター）</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
            開催準備の全体進捗と当日のリアルタイム状況を俯瞰する「本部ダッシュボード」、会議・許認可の「総合カレンダー＆スケジュール管理」、および全{{ $totalPdfReportTypes }}種PDFを統合出力・確定保存する「帳票センター」の操作方法です。
        </p>
    </div>

    <!-- 2.1 本部ダッシュボード -->
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">📊 2.1 本部ダッシュボード（準備モード／当日モード）</h3>
            <a href="{{ route('dashboard') }}" class="font-mono text-xs text-indigo-600 hover:underline">/dashboard ↗</a>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '02_dashboard.png',
            'alt' => '本部ダッシュボード実画面キャプチャ',
            'caption' => '本部ダッシュボード (/dashboard)',
            'windowTitle' => '【実画面】本部ダッシュボード (/dashboard)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-indigo-950">📋 準備モード（通常・事前計画時）</h4>
                <ul class="list-disc list-inside text-[11px] text-indigo-900 space-y-1 leading-relaxed">
                    <li>年間フェーズと本祭までのカウントダウンバナー</li>
                    <li><strong>開催準備チェックリスト</strong>（完了スコア％）</li>
                    <li>4大KPIストリップ（スタッフ・担当班・資機材・ござ市申込等）</li>
                    <li>直近会議・許認可期限カード、運行日程ゲートウェイ、ござ市運営ショートカット、リソースサマリー</li>
                </ul>
            </div>
            <div class="p-4 bg-emerald-50/70 border border-emerald-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-emerald-950">🟢 当日モード（司令塔コックピット）</h4>
                <ul class="list-disc list-inside text-[11px] text-emerald-900 space-y-1 leading-relaxed">
                    <li>ヘッダー中央で「🟢 当日」に切り替えると自動表示</li>
                    <li>現在進行中（NOW）と次の予定（NEXT）のリアルタイム監視</li>
                    <li>道路交通規制状況カード、本部からの素早い移動導線</li>
                    <li>サーバー時刻同期のリアルタイムクロック表示</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- 2.2 総合カレンダー・スケジュール管理 -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">📅 2.2 総合カレンダー・年間スケジュール＆ワンクリックLINE招集</h3>
            <div class="flex items-center gap-2 font-mono text-xs">
                <a href="{{ route('calendar.index') }}" class="text-indigo-600 hover:underline">/calendar ↗</a>
                <a href="{{ route('schedules.index') }}" class="text-indigo-600 hover:underline">/schedules ↗</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @include('manual.partials._screenshot', [
                'image' => '03_calendar.png',
                'alt' => '総合カレンダー実画面キャプチャ',
                'caption' => '総合カレンダー (/calendar)',
                'windowTitle' => '【実画面】総合カレンダー (/calendar)',
            ])
            @include('manual.partials._screenshot', [
                'image' => '04_annual_schedules.png',
                'alt' => 'スケジュール管理実画面キャプチャ',
                'caption' => '年間スケジュール管理 (/schedules)',
                'windowTitle' => '【実画面】スケジュール管理 (/schedules)',
            ])
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">ドラッグ＆ドロップ日程調整</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">総合カレンダーでは種別パレットから日付枠へのドロップで予定を新規作成でき、既存予定の日程移動も直感的に行えます。</p>
            </div>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">ワンクリックLINE招集テキスト生成</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">スケジュール管理の各予定から、日時・場所・議題・持ち物を含んだLINEグループ連絡用テキストを自動整形してコピーできます。</p>
            </div>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">iCal (.ics) ＆ 年間一覧PDF</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">個別または年間の予定をiCalファイル（.ics）でスマホ・Googleカレンダーへ取り込めるほか、西暦年単位のスケジュールPDF（A4横）を出力できます。</p>
            </div>
        </div>
    </div>

    <!-- 2.3 帳票センター -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="px-2 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-bold uppercase tracking-wider">New Module</span>
                <h3 class="text-base sm:text-lg font-black text-slate-900 mt-1">📄 2.3 帳票センター（PDF統合出力＆確定版スナップショット管理）</h3>
            </div>
            <a href="{{ route('pdf-reports.index') }}" class="font-mono text-xs text-indigo-600 hover:underline">/pdf-reports ↗</a>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '12_pdf_reports.png',
            'alt' => '帳票センター実画面キャプチャ',
            'caption' => '帳票センター (/pdf-reports)',
            'windowTitle' => '【実画面】帳票センター (/pdf-reports)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-slate-900">最新PDF出力タブ（全{{ $totalPdfReportTypes }}種・回次連動）</h4>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-1 leading-relaxed">
                    <li>対象開催回次・スタッフ対象範囲（当該回次配置／全稼働）・指定運行日を切り替えて即時ダウンロード。</li>
                    <li>運行日別進行表・白地図・来場者マップなど複数レコードを持つ帳票は子行に展開して個別出力可能。</li>
                    <li>閲覧者（<code class="font-mono bg-white px-1 rounded">viewer</code>）では個人情報を含む帳票が自動制限されます。</li>
                </ul>
            </div>
            <div class="p-4 bg-amber-50/70 border border-amber-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-amber-950">確定スナップショット履歴タブ（証跡アーカイブ）</h4>
                <ul class="list-disc list-inside text-[11px] text-amber-900 space-y-1 leading-relaxed">
                    <li>「個別確定保存」およびチェックボックス選択による「<strong>📦 選択帳票を一括確定保存</strong>」に対応。</li>
                    <li>保存済みPDFは非公開ストレージに保管され、ログイン認証必須で過去版をダウンロード可能。</li>
                    <li><strong>管理者</strong>は確定版にロック保護を設定し、誤削除を防止できます（バージョン名・メモ編集、バッチ単位・カテゴリ絞り込み対応）。</li>
                </ul>
            </div>
        </div>
    </div>
</section>
