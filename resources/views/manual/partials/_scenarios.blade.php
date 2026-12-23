<!-- ========================================== -->
<!-- 特集2: シナリオ別操作手順ガイド (全10実践シナリオ) -->
<!-- ========================================== -->
<section id="sec-scenarios" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-emerald-600 font-bold text-xs uppercase tracking-wider mb-1">
                <span>Practical Workflows</span>
                <span>•</span>
                <span>Step-by-Step Scenarios</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">🧭 シナリオ別操作手順ガイド（時期・役割別の実践10選）</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                「今の時期に何をどの順番で操作すればよいか」を10個の実践シナリオにまとめました。下のカテゴリボタンで絞り込めます。
            </p>
        </div>
        <span id="scenarioCountBadge" class="inline-flex items-center self-start lg:self-auto px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold font-mono shrink-0">
            10 シナリオ表示中
        </span>
    </div>

    <!-- カテゴリフィルタ -->
    <div class="flex flex-wrap items-center gap-2 text-xs print:hidden" role="group" aria-label="シナリオカテゴリ絞り込み">
        <button type="button" data-scenario-filter="all" aria-pressed="true"
            class="px-3 py-1.5 rounded-xl border font-bold transition cursor-pointer bg-indigo-600 text-white border-indigo-600 shadow-2xs">
            すべて (10)
        </button>
        <button type="button" data-scenario-filter="planning" aria-pressed="false"
            class="px-3 py-1.5 rounded-xl border font-bold transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-slate-50">
            📋 事前準備 (3)
        </button>
        <button type="button" data-scenario-filter="goza" aria-pressed="false"
            class="px-3 py-1.5 rounded-xl border font-bold transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-slate-50">
            🎪 ござ市・会場 (3)
        </button>
        <button type="button" data-scenario-filter="operation" aria-pressed="false"
            class="px-3 py-1.5 rounded-xl border font-bold transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-slate-50">
            🟢 当日運行 (2)
        </button>
        <button type="button" data-scenario-filter="trouble" aria-pressed="false"
            class="px-3 py-1.5 rounded-xl border font-bold transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-slate-50">
            🛠️ 緊急・事後精算 (2)
        </button>
    </div>

    <!-- 10シナリオカード -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <!-- Scenario 01 -->
        <article class="scenario-card p-4 bg-slate-50/70 border border-slate-200 rounded-2xl space-y-2.5" data-scenario-category="planning">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-indigo-600 text-white font-mono font-bold text-[11px]">Scenario 01</span>
                    <h3 class="text-sm font-black text-slate-900">年度立ち上げ（開催回次・運行日程・組織構築・会議＆LINE招集）</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">事前準備</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li><strong><a href="{{ route('festival-editions.index') }}" class="text-indigo-600 hover:underline">開催回次管理</a></strong>で今年度の開催回次を新規登録し、上部コンテキストバーで選択します。</li>
                <li><strong><a href="{{ route('timetables.index') }}" class="text-indigo-600 hover:underline">運行日程管理</a></strong>で各開催日の運行枠・道路規制時間・まつり開催時間を登録します。</li>
                <li><strong><a href="{{ route('organizations.index') }}" class="text-indigo-600 hover:underline">組織管理</a></strong>で部門・係・役員体制を更新し、必要に応じ組織図PDFを出力します。</li>
                <li><strong><a href="{{ route('calendar.index') }}" class="text-indigo-600 hover:underline">総合カレンダー</a></strong>・<strong><a href="{{ route('schedules.index') }}" class="text-indigo-600 hover:underline">スケジュール管理</a></strong>で会議・許認可期限を登録し、LINE招集文をコピーして配布します。</li>
            </ol>
        </article>

        <!-- Scenario 02 -->
        <article class="scenario-card p-4 bg-slate-50/70 border border-slate-200 rounded-2xl space-y-2.5" data-scenario-category="planning">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-indigo-600 text-white font-mono font-bold text-[11px]">Scenario 02</span>
                    <h3 class="text-sm font-black text-slate-900">ボランティア募集（Webセルフ登録公開・名簿管理・QR名札印刷）</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">事前準備</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li><strong><a href="{{ route('staff.index') }}" class="text-indigo-600 hover:underline">スタッフ名簿</a></strong>上部の「Webセルフ登録受付」バーで公開ONと受付締切日時を設定します。</li>
                <li>登録案内文をワンクリックコピーし、地域LINEやメールで公開URL（<code class="font-mono bg-white px-1 rounded border border-slate-200">/join</code>）を周知します。</li>
                <li>登録されたメンバーは氏名＋カナで自動名寄せされ、名簿へ反映されます（既存スタッフの情報は手動編集・無効化で整理）。</li>
                <li>開催直前に「QR名札一括印刷」または<strong><a href="{{ route('pdf-reports.index') }}" class="text-indigo-600 hover:underline">帳票センター</a></strong>からA4 8面名札カードを印刷します。</li>
            </ol>
        </article>

        <!-- Scenario 03 -->
        <article class="scenario-card p-4 bg-slate-50/70 border border-slate-200 rounded-2xl space-y-2.5" data-scenario-category="planning">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-indigo-600 text-white font-mono font-bold text-[11px]">Scenario 03</span>
                    <h3 class="text-sm font-black text-slate-900">運行計画・人員配置の完成（担当班・タスクグループ・進行表確認）</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">事前準備</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li><strong><a href="{{ route('sections.index') }}" class="text-indigo-600 hover:underline">担当班マスター</a></strong>を整備し、<strong><a href="{{ route('assignments.index', ['tab' => 'planning']) }}" class="text-indigo-600 hover:underline">人員配置（編成・計画配置タブ）</a></strong>へマスター一括追加または過去回次コピーで班を編成します。</li>
                <li>各担当班に「👑班長」と計画メンバーを配置し、専任固定／流動可の区分を設定します。</li>
                <li><strong><a href="{{ route('tasks.index') }}" class="text-indigo-600 hover:underline">タスク管理</a></strong>で日時ベースのタスクグループと作業タスク（＋複数グループへの共通タスク一括登録）を作成し、担当班を割り当てます。</li>
                <li><strong><a href="{{ route('timetable.index') }}" class="text-indigo-600 hover:underline">当日進行表・帳票</a></strong>で時間重複や抜け漏れを確認し、A4横進行表PDF・体制PDF・配置表PDFを出力します。</li>
            </ol>
        </article>

        <!-- Scenario 04 -->
        <article class="scenario-card p-4 bg-orange-50/60 border border-orange-200 rounded-2xl space-y-2.5" data-scenario-category="goza">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-orange-600 text-white font-mono font-bold text-[11px]">Scenario 04</span>
                    <h3 class="text-sm font-black text-slate-900">ござ市 募集〜審査〜出店者確定（単価設定・28項目CSV取込・審査）</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-orange-100 text-orange-800 border border-orange-200 text-[10px] font-bold">ござ市・会場</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li><strong><a href="{{ route('goza.pricing.index') }}" class="text-indigo-600 hover:underline">料金・貸出単価設定</a></strong>で今年度の出店料・貸出品・当日販売品単価を確認・改定します。</li>
                <li><strong><a href="{{ route('goza.applications.import') }}" class="text-indigo-600 hover:underline">Web申込CSVインポート</a></strong>で28項目CSVをアップロードし、解析プレビューで重複・テスト行・名寄せを確認後に取込確定します。</li>
                <li><strong><a href="{{ route('goza.applications.index') }}" class="text-indigo-600 hover:underline">申込・審査</a></strong>で過去評価（★要注意等）や食品衛生/火気条件を確認し、個別または一括で審査・通知状況を更新します。</li>
                <li><strong><a href="{{ route('goza.roster.index') }}" class="text-indigo-600 hover:underline">出店・機材・料金一覧</a></strong>で確定出店者の機材内訳と請求合計を最終確認し、一覧PDFを出力します。</li>
            </ol>
        </article>

        <!-- Scenario 05 -->
        <article class="scenario-card p-4 bg-emerald-50/60 border border-emerald-200 rounded-2xl space-y-2.5" data-scenario-category="goza">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-emerald-600 text-white font-mono font-bold text-[11px]">Scenario 05</span>
                    <h3 class="text-sm font-black text-slate-900">会場図面・来場者マップ作成（ブース台帳・白地図3種・マップ同期）</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold">ござ市・会場</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li><strong><a href="{{ route('booth-facility-masters.index') }}" class="text-indigo-600 hover:underline">ブース・設備マスター</a></strong>へ出店ブースや本陣・給水・トイレ等の設備を登録します（過去回次コピー可）。</li>
                <li><strong><a href="{{ route('site-maps.index') }}" class="text-indigo-600 hover:underline">白地図</a></strong>で「ブース・設備配置図」「カラーコーン配置図」を作成し、20m衛生圏チェック・整列・吹き出し注記を整えてA3 1/400 PDFを出力します。</li>
                <li><strong><a href="{{ route('visitor-maps.index') }}" class="text-indigo-600 hover:underline">来場者マップ</a></strong>を作成し、「会場配置・白地図と同期」でスポットを取り込み、自動整列・位置入替で読みやすく仕上げます。</li>
                <li>「仕上がり確認」プレビューで確認後、配布用紙サイズ（A3/B4/A4横）に合わせてPDFを出力します。</li>
            </ol>
        </article>

        <!-- Scenario 06 -->
        <article class="scenario-card p-4 bg-emerald-50/60 border border-emerald-200 rounded-2xl space-y-2.5" data-scenario-category="goza">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-emerald-600 text-white font-mono font-bold text-[11px]">Scenario 06</span>
                    <h3 class="text-sm font-black text-slate-900">資機材必要数・レンタル発注と搬入・搬出経路図の作成</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold">ござ市・会場</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li><strong><a href="{{ route('equipments.index') }}" class="text-indigo-600 hover:underline">機材台帳</a></strong>と<strong><a href="{{ route('locations.index') }}" class="text-indigo-600 hover:underline">拠点管理</a></strong>（倉庫・駐車場・交通規制時間）を最新化します。</li>
                <li><strong><a href="{{ route('equipments.requirements.index') }}" class="text-indigo-600 hover:underline">年次 資機材必要数・在庫管理</a></strong>で「自動算定反映」を実行し、ござ市貸出・ブース設備・カラーコーン配置図の合計数と在庫過不足を確認します。</li>
                <li><strong><a href="{{ route('equipments.rentals.index') }}" class="text-indigo-600 hover:underline">レンタル数量・料金</a></strong>で発注数量・単価・諸経費を確定し、見積内訳書PDF/CSVを出力します。</li>
                <li><strong><a href="{{ route('site-maps.index', ['map_type' => 'logistics_route']) }}" class="text-indigo-600 hover:underline">搬入・搬出経路図</a></strong>で拠点・移動順・積載機材・注意吹き出しを作図し、A3 1枚完結PDFを配布します。</li>
            </ol>
        </article>

        <!-- Scenario 07 -->
        <article class="scenario-card p-4 bg-amber-50/70 border border-amber-200 rounded-2xl space-y-2.5" data-scenario-category="operation">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-amber-600 text-white font-mono font-bold text-[11px]">Scenario 07</span>
                    <h3 class="text-sm font-black text-slate-900">当日・本部司令塔オペレーション（当日モード・受付・飛び込み・応援派遣）</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold">当日運行</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li>ヘッダー中央のモード切替を「<strong>🟢 当日</strong>」に切り替え、<strong><a href="{{ route('dashboard') }}" class="text-indigo-600 hover:underline">本部ダッシュボード（司令塔コックピット）</a></strong>を開きます。</li>
                <li>朝の受付では<strong><a href="{{ route('assignments.index', ['tab' => 'checkin']) }}" class="text-indigo-600 hover:underline">人員配置（当日受付・飛び込みタブ）</a></strong>で出欠・名札/法被/資料配布を記録。当日飛び込み参加者はその場で登録しQRコードを表示します。</li>
                <li>ヘッダー右上の<strong>🔔 現場要請通知ベル</strong>に班長からの応援・機材要請が届いたら、内容を確認し「手配」→「完了」で処理します。</li>
                <li><strong><a href="{{ route('assignments.index', ['tab' => 'dispatch']) }}" class="text-indigo-600 hover:underline">空き時間・応援派遣タブ</a></strong>で本部待機または他班の流動可メンバーを一時応援派遣し、任務終了後に「帰任」処理を行います。</li>
            </ol>
        </article>

        <!-- Scenario 08 -->
        <article class="scenario-card p-4 bg-amber-50/70 border border-amber-200 rounded-2xl space-y-2.5" data-scenario-category="operation">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-amber-600 text-white font-mono font-bold text-[11px]">Scenario 08</span>
                    <h3 class="text-sm font-black text-slate-900">当日・ござ市運営（7種チェックシート・受付集金・インシデント記録）</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold">当日運行</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li>前日までに<strong><a href="{{ route('goza.checkin.index') }}" class="text-indigo-600 hover:underline">当日受付・集金</a></strong>から現場用7種PDF（許可証・保健所提出・①受付集金・②備品引渡・③設営巡回・④追加ゴミ袋販売 等）を印刷します。</li>
                <li>当日は紙シートで両日統合の受付・現金集金・備品引渡・設営巡回・追加ゴミ袋販売を記帳します。</li>
                <li>はみ出し陳列・破損・未返却・苦情等が発生したら<strong><a href="{{ route('goza.incidents.index') }}" class="text-indigo-600 hover:underline">インシデント記録</a></strong>の定型ボタンを使って即時記録します。</li>
                <li>終了後に「当日受付・集金」画面へ1日目・2日目の出欠・集金額・当日販売数を一括転記・保存します。</li>
            </ol>
        </article>

        <!-- Scenario 09 -->
        <article class="scenario-card p-4 bg-rose-50/60 border border-rose-200 rounded-2xl space-y-2.5" data-scenario-category="trouble">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-rose-600 text-white font-mono font-bold text-[11px]">Scenario 09</span>
                    <h3 class="text-sm font-black text-rose-950">緊急トラブル対応（急な欠席・名札紛失・雨天順延・当日現場要請）</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-200 text-[10px] font-bold">緊急・事後精算</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li><strong>急な欠席:</strong> 人員配置の当日受付タブで欠席記録し、空き時間・応援派遣タブから代替メンバーを一時派遣します。</li>
                <li><strong>名札・QR紛失:</strong> <strong><a href="{{ route('staff.index') }}" class="text-indigo-600 hover:underline">スタッフ名簿</a></strong>で「トークン再発行」を実行して旧QRを即座に無効化し、新しい名札を単一印刷します。</li>
                <li><strong>雨天・時間変更:</strong> 運行日程管理やタスク管理で時刻を更新すると、現場のマイシフト画面（リアルタイム同期）と進行表へ即時反映されます。</li>
                <li><strong>現場の不足・破損:</strong> 班長はスマホの「👑班長コンソール」から人員応援要請／必要機材申請を送信し、本部の🔔通知ベルと連携します。</li>
            </ol>
        </article>

        <!-- Scenario 10 -->
        <article class="scenario-card p-4 bg-rose-50/60 border border-rose-200 rounded-2xl space-y-2.5" data-scenario-category="trouble">
            <div class="flex items-start justify-between gap-2">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-lg bg-slate-800 text-white font-mono font-bold text-[11px]">Scenario 10</span>
                    <h3 class="text-sm font-black text-slate-900">開催後の事後精算・年度評価確定・帳票スナップショット保存</h3>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-200 text-[10px] font-bold">緊急・事後精算</span>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-slate-700 leading-relaxed">
                <li><strong><a href="{{ route('goza.settlement.index') }}" class="text-indigo-600 hover:underline">事後精算・評価確定</a></strong>で契約確定額・現金総収入・未収差額を照合し、精算CSVを出力します。</li>
                <li>インシデント記録を参照しながら、各出店者の年度評価（○良好／●普通／★要注意）を一括保存し、次年度審査へ引き継ぎます。</li>
                <li><strong><a href="{{ route('pdf-reports.index') }}" class="text-indigo-600 hover:underline">帳票センター</a></strong>で当該開催回次の主要PDFを選択し、「選択帳票を一括確定保存」で非公開ストレージへ確定アーカイブします。</li>
                <li>管理者は確定スナップショットに「ロック保護」を設定し、次年度の準備・監査時に改変前の証跡として参照します。</li>
            </ol>
        </article>
    </div>
</section>
