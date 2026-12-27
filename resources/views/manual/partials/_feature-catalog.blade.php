<!-- ========================================== -->
<!-- 特集1: 全機能一覧・画面カタログ (4ワークスペース完全対応) -->
<!-- ========================================== -->
<section id="sec-feature-catalog" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div>
        <div class="flex items-center space-x-2 text-indigo-600 font-bold text-xs uppercase tracking-wider mb-1">
            <span>Feature Directory</span>
            <span>•</span>
            <span>4 Workspaces &amp; Navigation Map</span>
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">🌟 全機能一覧・画面カタログ（左サイドバー4ワークスペース完全対応）</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
            左スリムサイドバーの4ワークスペース（<strong>🏠 ホーム・司令塔</strong>／<strong>⏱️ 運行・人員・資機材</strong>／<strong>🎪 ござ市・会場</strong>／<strong>🗂️ マスター・設定</strong>）全18メニューと、上部コンテキストバー・共通ユーティリティ・現場モバイル機能を網羅しています。各画面名をクリックすると直接移動できます。
        </p>
    </div>

    <div class="space-y-5">
        <!-- 1. ホーム・司令塔 -->
        <div class="border border-slate-200 rounded-2xl overflow-hidden">
            <div class="bg-slate-900 text-white px-4 py-2.5 flex items-center justify-between text-xs font-bold">
                <span class="flex items-center space-x-2">
                    <span>🏠</span>
                    <span>1. ホーム・司令塔 — 進捗把握・年間工程・PDF統合出力</span>
                </span>
                <span class="text-[10px] font-mono text-indigo-300 bg-indigo-500/20 px-2 py-0.5 rounded">3メニュー</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2 px-3.5 w-48">機能・画面名</th>
                            <th class="py-2 px-3.5 w-40">URL</th>
                            <th class="py-2 px-3.5 w-32">閲覧・操作権限</th>
                            <th class="py-2 px-3.5">主な機能・できること</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('dashboard') }}" class="text-indigo-600 hover:underline">📊 本部ダッシュボード</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/dashboard</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">全ログインユーザー</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">準備モード（開催準備チェックリスト・4大KPI・会議/許認可/運行日カード）と当日モード（司令塔コックピット）を自動切替表示。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('calendar.index') }}" class="text-indigo-600 hover:underline">📅 総合カレンダー・予定</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/calendar / /schedules</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">月間カレンダー（D&amp;D登録・移動）と年間スケジュール一覧。LINE招集文ワンクリック生成・iCal（.ics）・PDF出力に対応。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('pdf-reports.index') }}" class="text-indigo-600 hover:underline">📄 帳票センター</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/pdf-reports</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]">全ロール（個人情報制御）</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">開催回次別の全{{ $totalPdfReportTypes }}種PDF即時出力と、確定版スナップショットの個別／一括保存・ロック保護・履歴管理。</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 2. 運行・人員・資機材 -->
        <div class="border border-slate-200 rounded-2xl overflow-hidden">
            <div class="bg-indigo-950 text-white px-4 py-2.5 flex items-center justify-between text-xs font-bold">
                <span class="flex items-center space-x-2">
                    <span>⏱️</span>
                    <span>2. 運行・人員・資機材 — 運行日程・タスク計画・当日進行表・人員配置・資機材手配</span>
                </span>
                <span class="text-[10px] font-mono text-indigo-200 bg-indigo-500/20 px-2 py-0.5 rounded">5メニュー</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2 px-3.5 w-48">機能・画面名</th>
                            <th class="py-2 px-3.5 w-40">URL</th>
                            <th class="py-2 px-3.5 w-32">閲覧・操作権限</th>
                            <th class="py-2 px-3.5">主な機能・できること</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('timetables.index') }}" class="text-indigo-600 hover:underline">📆 運行日程</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/timetables</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">各開催日の運行枠・道路交通規制時間・まつり開催時間帯の登録、過去日程からの複製管理。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('tasks.index') }}" class="text-indigo-600 hover:underline">📝 タスク管理</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/tasks</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">運行日非依存の日時ベース作業計画。タスクグループ管理、担当班割当、複数グループへの「共通タスク一括登録」に対応。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('timetable.index') }}" class="text-indigo-600 hover:underline">⏱️ 当日進行表・帳票</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/timetable</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">全ログインユーザー</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">時間軸×担当班の全体進行マトリクス表。道路規制・まつり開催帯バー、現在時刻Nowライン、A4横PDF/HTMLプレビュー出力。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('assignments.index') }}" class="text-indigo-600 hover:underline">👥 人員配置</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/assignments</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">3タブ統合ワークスペース：①編成・計画配置 ②当日受付・飛び込み登録（即時QR発行） ③空き時間・応援派遣＆帰任。体制/配置表/点呼表PDF出力。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('equipments.requirements.index') }}" class="text-indigo-600 hover:underline">🧮 資機材手配・レンタル</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/equipments/requirements / /rentals</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">開催回次別の資機材必要数・在庫・自動算定同期（<a href="{{ route('equipments.requirements.index') }}" class="text-indigo-600 underline">年次必要数・在庫</a>）と、<a href="{{ route('equipments.rentals.index') }}" class="text-indigo-600 underline">レンタル数量・料金</a>の見積内訳書PDF/CSV出力。</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3. ござ市・会場 -->
        <div class="border border-slate-200 rounded-2xl overflow-hidden">
            <div class="bg-orange-950 text-white px-4 py-2.5 flex items-center justify-between text-xs font-bold">
                <span class="flex items-center space-x-2">
                    <span>🎪</span>
                    <span>3. ござ市・会場 — 出店審査・会場図面・来場者マップ・当日受付・事後精算</span>
                </span>
                <span class="text-[10px] font-mono text-orange-200 bg-orange-500/20 px-2 py-0.5 rounded">7メニュー</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2 px-3.5 w-48">機能・画面名</th>
                            <th class="py-2 px-3.5 w-44">URL</th>
                            <th class="py-2 px-3.5 w-32">閲覧・操作権限</th>
                            <th class="py-2 px-3.5">主な機能・できること</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('goza.applications.index') }}" class="text-indigo-600 hover:underline">📝 申込・審査</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/goza/applications</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-orange-50 text-orange-800 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">ござ市申込台帳、28項目Web申込CSV取込・クレンジング（<a href="{{ route('goza.applications.import') }}" class="text-indigo-600 underline">インポート画面</a>）、個別/一括審査、申込一覧PDF。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('goza.roster.index') }}" class="text-indigo-600 hover:underline">📋 出店・機材・料金一覧</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/goza/roster</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">全ロール（個人情報制御）</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">確定出店者ごとの区画数・貸出機材数量の横展開、出店料/レンタル料/合計金額の確認とPDF出力。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('booth-facility-masters.index') }}" class="text-indigo-600 hover:underline">🗂️ ブース・設備マスター</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/booth-facility-masters</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">開催回次単位の出店ブース・現場設備（本陣/給水/トイレ等）台帳。過去回次からの一括コピーに対応。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('site-maps.index') }}" class="text-indigo-600 hover:underline">🗺️ 白地図</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/site-maps</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">統合白地図3種（🎪ブース・設備配置図／🔺カラーコーン配置図／🚚搬入・搬出経路図）の作成・編集・A3 1/400 ベクターPDF出力。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('visitor-maps.index') }}" class="text-indigo-600 hover:underline">🗾 来場者マップ</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/visitor-maps</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">来場者配布用ガイドマップ。北側/南側の表裏編集、会場配置・白地図からの同期、自動整列、スポット入替、A3/B4/A4 PDF出力。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('goza.checkin.index') }}" class="text-indigo-600 hover:underline">🧾 当日受付・事案</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/goza/checkin / /incidents</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">現場用7種PDFチェックシート/提出帳票出力、両日統合の出欠・現金集金・当日販売転記、<a href="{{ route('goza.incidents.index') }}" class="text-indigo-600 underline">インシデント記録</a>。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('goza.settlement.index') }}" class="text-indigo-600 hover:underline">📊 事後精算・評価確定</a>
                            </td>
                            <td class="py-2.5 px-3.5 font-mono text-[11px] text-slate-500">/goza/settlement</td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">契約額・現金総収入・未収差額の集計CSV出力、および次回審査へ引き継ぐ出店者年度評価（○良好／●普通／★要注意）確定。</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. マスター・設定 -->
        <div class="border border-slate-200 rounded-2xl overflow-hidden">
            <div class="bg-slate-800 text-white px-4 py-2.5 flex items-center justify-between text-xs font-bold">
                <span class="flex items-center space-x-2">
                    <span>🗂️</span>
                    <span>4. マスター・設定 — 組織・人員・出店者・資機材・会場・開催回次・権限</span>
                </span>
                <span class="text-[10px] font-mono text-amber-300 bg-amber-500/20 px-2 py-0.5 rounded">4グループ</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="py-2 px-3.5 w-48">サイドバー項目</th>
                            <th class="py-2 px-3.5 w-52">含まれるサブ画面タブ</th>
                            <th class="py-2 px-3.5 w-32">閲覧・操作権限</th>
                            <th class="py-2 px-3.5">主な機能・できること</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('staff.index') }}" class="text-indigo-600 hover:underline">👷 スタッフ・組織・班</a>
                            </td>
                            <td class="py-2.5 px-3.5 text-[11px] text-slate-600">
                                <a href="{{ route('staff.index') }}" class="text-indigo-600 hover:underline">スタッフ名簿</a> ／
                                <a href="{{ route('organizations.index') }}" class="text-indigo-600 hover:underline">組織管理</a> ／
                                <a href="{{ route('sections.index') }}" class="text-indigo-600 hover:underline">担当班マスター</a>
                            </td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">スタッフ台帳・QR名札・Webセルフ登録受付制御・CSV出力、実行委員会組織図ツリー・PDF、担当班の階層/アイコン定義。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('vendors.index') }}" class="text-indigo-600 hover:underline">🏪 出店者・料金設定</a>
                            </td>
                            <td class="py-2.5 px-3.5 text-[11px] text-slate-600">
                                <a href="{{ route('vendors.index') }}" class="text-indigo-600 hover:underline">出展・出店者マスター</a> ／
                                <a href="{{ route('goza.pricing.index') }}" class="text-indigo-600 hover:underline">料金・貸出単価設定</a>
                            </td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">出店者の連絡先・評価履歴・相性関係・CSV入出力、および随時改定できる出店料・貸出品・当日販売品単価マスター。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('equipments.index') }}" class="text-indigo-600 hover:underline">📦 機材・拠点・会場</a>
                            </td>
                            <td class="py-2.5 px-3.5 text-[11px] text-slate-600">
                                <a href="{{ route('equipments.index') }}" class="text-indigo-600 hover:underline">機材台帳</a> ／
                                <a href="{{ route('locations.index') }}" class="text-indigo-600 hover:underline">拠点</a> ／
                                <a href="{{ route('areas.index') }}" class="text-indigo-600 hover:underline">エリア</a> ／
                                <a href="{{ route('site-base-maps.index') }}" class="text-indigo-600 hover:underline">白地図マスター</a>
                            </td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">管理者 / オペレーター</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">保有・レンタル・私物の機材マスター台帳、拠点と交通規制時間、エリア定義、CAD白地図SVG管理（年次の必要数・在庫／レンタル手配は「運行・人員・資機材」配下へ昇格）。</td>
                        </tr>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 font-bold">
                                <a href="{{ route('festival-editions.index') }}" class="text-indigo-600 hover:underline">⚙️ 開催回次・ユーザー権限</a>
                            </td>
                            <td class="py-2.5 px-3.5 text-[11px] text-slate-600">
                                <a href="{{ route('festival-editions.index') }}" class="text-indigo-600 hover:underline">開催回次管理</a> ／
                                <a href="{{ route('users.index') }}" class="text-indigo-600 hover:underline">ユーザー管理</a>
                            </td>
                            <td class="py-2.5 px-3.5"><span class="px-1.5 py-0.5 rounded bg-purple-100 text-purple-800 font-bold text-[10px]">管理者中心</span></td>
                            <td class="py-2.5 px-3.5 text-slate-600">年度ごとの開催回次登録、本部アカウントと3ロール（管理者/オペレーター/閲覧者）管理（各日の運行日程管理は「運行・人員・資機材」配下へ昇格）。</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 共通ユーティリティ & 現場モバイル機能 -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50/40">
                <div class="bg-slate-900 text-white px-4 py-2.5 font-bold flex items-center justify-between">
                    <span>⚙️ 上部コンテキストバー &amp; 共通ユーティリティ</span>
                    <span class="text-[10px] text-indigo-300 font-mono">全画面共通</span>
                </div>
                <div class="p-3.5 space-y-2">
                    <div class="p-2.5 bg-white border border-slate-200 rounded-xl">
                        <div class="font-bold text-slate-900 flex items-center justify-between">
                            <span>🗓️ 開催回次 × 準備/当日モード切替</span>
                            <span class="font-mono text-[10px] text-slate-400">ヘッダー中央</span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5">選択した開催回次と「📋 準備」「🟢 当日」モードが全画面の初期絞り込み・ダッシュボード表示・モバイル下部タブに連動します。</p>
                    </div>
                    <div class="p-2.5 bg-white border border-slate-200 rounded-xl">
                        <div class="font-bold text-slate-900 flex items-center justify-between">
                            <span>🔍 横断クイック検索 &amp; サイドバー開閉</span>
                            <span class="font-mono text-[10px] text-indigo-600 bg-indigo-50 px-1.5 rounded">Ctrl+K / [</span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5">全画面から <code class="font-mono bg-slate-100 px-1 rounded">Ctrl+K</code>（Mac: <code class="font-mono bg-slate-100 px-1 rounded">Cmd+K</code>）で画面・スタッフ・出店者・予定・タスクを横断検索。<code class="font-mono bg-slate-100 px-1 rounded">[</code> キーで左サイドバーを折りたたみできます。</p>
                    </div>
                    <div class="p-2.5 bg-white border border-slate-200 rounded-xl">
                        <div class="font-bold text-slate-900 flex items-center justify-between">
                            <span>🔔 現場要請通知ベル &amp; ❓ ヘルプメニュー</span>
                            <span class="font-mono text-[10px] text-amber-700 bg-amber-50 px-1.5 rounded">リアルタイム</span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5">班長からの人員応援・機材申請をバッジ通知し、その場で「手配／完了」処理。右上の❓アイコンから本マニュアル・<a href="{{ route('presentation.index') }}" class="text-indigo-600 underline">幹事会プレゼン</a>・<a href="{{ route('staff.join') }}" target="_blank" class="text-indigo-600 underline">セルフ登録 ↗</a> へアクセスできます。</p>
                    </div>
                </div>
            </div>

            <div class="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50/40">
                <div class="bg-emerald-900 text-white px-4 py-2.5 font-bold flex items-center justify-between">
                    <span>📱 現場モバイル・公開ページ &amp; 帳票</span>
                    <span class="text-[10px] text-emerald-200 font-mono">認証不要/トークン認証</span>
                </div>
                <div class="p-3.5 space-y-2">
                    <div class="p-2.5 bg-white border border-slate-200 rounded-xl">
                        <div class="font-bold text-slate-900 flex items-center justify-between">
                            <a href="{{ route('staff.join') }}" target="_blank" class="text-emerald-700 hover:underline">🌐 ボランティアWebセルフ登録 ↗</a>
                            <span class="font-mono text-[10px] text-slate-400">/join</span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5">ログイン不要の公募登録フォーム。本部側での公開ON/OFF・受付期間設定・案内文コピー・自動名寄せに対応。</p>
                    </div>
                    <div class="p-2.5 bg-white border border-slate-200 rounded-xl">
                        <div class="font-bold text-slate-900 flex items-center justify-between">
                            <span>📱 現場マイシフト &amp; 👑 班長コンソール</span>
                            <span class="font-mono text-[10px] text-slate-400">/my/shift/{token}</span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5">名札QRからログイン不要で起動。受付状況確認、所属班タイムライン（NOW/NEXT）、iCal保存、班長専用コンソール（点呼表PDF・応援/機材申請）を搭載。</p>
                    </div>
                    <div class="p-2.5 bg-white border border-indigo-200 rounded-xl">
                        <div class="font-bold text-indigo-950 flex items-center justify-between">
                            <span>📄 PDF帳票センター（全{{ $totalPdfReportTypes }}種＋確定履歴）</span>
                            <a href="#sec-reports" class="text-[10px] text-indigo-600 hover:underline font-bold">総覧へ ↓</a>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5">運営・組織・スタッフ（5）／進行・人員配置（4）／資機材・レンタル（2）／ござ市運営・届出（8）／図面・マップ（2）を1画面から統合出力・スナップショット保存。</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
