<!-- ========================================== -->
<!-- 第3章: 運行・人員・資機材（運行日程・タスク管理・当日進行表・人員配置・資機材手配） -->
<!-- ========================================== -->
<section id="sec-operations" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div>
        <div class="flex items-center space-x-2 text-indigo-600 font-bold text-xs uppercase tracking-wider mb-1">
            <span>Chapter 03</span>
            <span>•</span>
            <span>Timetables, Tasks, Matrix, Assignments &amp; Equipment Ops</span>
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">第3章 運行・人員・資機材（運行日程・タスク管理・当日進行表・人員配置・資機材手配）</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
            開催回次ごとの運行日程・作業タスク計画・当日進行表・人員配置・資機材手配／レンタルを「⏱️ 運行・人員・資機材」ワークスペースに集約しています。
        </p>
    </div>

    <!-- 3.0 運行日程管理 -->
    <div class="space-y-2 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">📆 運行日程管理（開催日・交通規制枠・複製）</h3>
            <a href="{{ route('timetables.index') }}" class="font-mono text-xs text-indigo-600 hover:underline">/timetables ↗</a>
        </div>
        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 leading-relaxed">
            各開催日の運行枠（対象日・道路交通規制時間・まつり開催時間帯）を登録し、過去回次の完了済み日程から新年度の日程をワンクリック複製できます。上部コンテキストバーの進行表・当日運営画面はここに紐づきます。
        </div>
    </div>

    <!-- 3.1 タスク管理 -->
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">📝 3.1 タスク管理（日時ベース・タスクグループ・共通タスク）</h3>
            <a href="{{ route('tasks.index') }}" class="font-mono text-xs text-indigo-600 hover:underline">/tasks ↗</a>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '06_timetables_plan.png',
            'alt' => 'タスク管理実画面キャプチャ',
            'caption' => 'タスク管理 (/tasks)',
            'windowTitle' => '【実画面】タスク管理 (/tasks)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">タスクグループと担当班割当</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">一連の作業をタスクグループにまとめ、グループ単位で担当班を紐づけます。日付範囲（開始日〜終了日）、担当班（未割当含む）、キーワードで高速に絞り込みできます。</p>
            </div>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">作業タスク詳細項目</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">開始/終了日時、場所、必要人数目安、種別（定例・スポット等）、最優先フラグ、作業内容・手順メモを登録できます。</p>
            </div>
            <div class="p-3.5 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-1">
                <div class="font-bold text-indigo-950">共通タスク一括登録</div>
                <p class="text-[11px] text-indigo-900 leading-relaxed">朝礼・昼休憩・撤収集合など複数グループに共通する業務は、「共通タスク登録」から選択した複数グループへ一度に一括作成できます。</p>
            </div>
        </div>
    </div>

    <!-- 3.2 当日進行表マトリクス -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">⏱️ 3.2 当日進行表マトリクス・帳票出力</h3>
            <a href="{{ route('timetable.index') }}" class="font-mono text-xs text-indigo-600 hover:underline">/timetable ↗</a>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '05_timetable_matrix.png',
            'alt' => '当日進行表マトリクス実画面キャプチャ',
            'caption' => '当日進行表マトリクス (/timetable)',
            'windowTitle' => '【実画面】当日進行表マトリクス (/timetable)',
        ])

        <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 leading-relaxed space-y-1.5">
            <p><strong>時間軸 × 担当班</strong>の2次元マトリクスで、その日の全タスクと「道路交通規制帯」「まつり開催時間帯」「現在時刻Nowライン」を一覧俯瞰できます。</p>
            <p>右上または<a href="{{ route('pdf-reports.index') }}" class="text-indigo-600 underline font-bold">帳票センター</a>から<strong>進行表マトリクスPDF（A4横）</strong>およびHTMLプレビューを出力でき、本部掲示や各班長配布用としてそのまま印刷可能です。</p>
        </div>
    </div>

    <!-- 3.3 人員配置 統合ワークスペース（3タブ） -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">👥 3.3 人員配置 統合ワークスペース（3タブ構成）</h3>
            <a href="{{ route('assignments.index') }}" class="font-mono text-xs text-indigo-600 hover:underline">/assignments ↗</a>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '07_sections.png',
            'alt' => '人員配置統合ワークスペース実画面キャプチャ',
            'caption' => '人員配置 統合ワークスペース (/assignments)',
            'windowTitle' => '【実画面】人員配置 統合ワークスペース (/assignments)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-2">
                <div class="font-bold text-indigo-950 flex items-center space-x-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px]">タブ1</span>
                    <span>編成・計画配置</span>
                </div>
                <ul class="list-disc list-inside text-[11px] text-indigo-900 space-y-1 leading-relaxed">
                    <li>担当班マスターからの<strong>単一追加／複数一括追加</strong></li>
                    <li><strong>過去回次コピー</strong>で前年の班編成と所属メンバーを複製</li>
                    <li>各班の集合場所・体制メモ設定、<strong>👑班長</strong>およびメンバー配置</li>
                    <li>メンバーごとの<strong>専任固定／流動可</strong>区分を設定</li>
                </ul>
            </div>

            <div class="p-4 bg-emerald-50/70 border border-emerald-200 rounded-xl space-y-2">
                <div class="font-bold text-emerald-950 flex items-center space-x-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[10px]">タブ2</span>
                    <span>当日受付・飛び込み</span>
                </div>
                <ul class="list-disc list-inside text-[11px] text-emerald-900 space-y-1 leading-relaxed">
                    <li>スタッフごとの<strong>出欠ステータス</strong>（受付済／欠席等）を即時更新</li>
                    <li><strong>名札・法被・資料</strong>の配布チェックを記録</li>
                    <li><strong>当日飛び込み参加者</strong>を即時スタッフ作成・班配置・受付済登録し、その場でマイシフトQRを表示</li>
                </ul>
            </div>

            <div class="p-4 bg-amber-50/70 border border-amber-200 rounded-xl space-y-2">
                <div class="font-bold text-amber-950 flex items-center space-x-1.5">
                    <span class="px-1.5 py-0.5 rounded bg-amber-600 text-white text-[10px]">タブ3</span>
                    <span>空き時間・応援派遣</span>
                </div>
                <ul class="list-disc list-inside text-[11px] text-amber-900 space-y-1 leading-relaxed">
                    <li>指定時間帯にタスクが空いている<strong>本部待機／他班（流動可）</strong>メンバーを自動抽出</li>
                    <li>応援先班へ複数名をまとめて<strong>一時応援派遣</strong>（要請紐付け可）</li>
                    <li>任務完了後はワンクリックで派遣元班へ<strong>帰任</strong></li>
                </ul>
            </div>
        </div>

        <!-- 運用仕様ボックス（テスト検証対象見出し） -->
        <div class="p-5 bg-gradient-to-br from-slate-50 to-indigo-50/50 border-2 border-indigo-200 rounded-2xl space-y-3 text-xs">
            <h4 class="text-sm font-black text-slate-900 flex items-center space-x-2">
                <span>🏛️</span>
                <span>担当班・班長・固定メンバー／一時応援派遣 運用仕様</span>
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="p-3.5 bg-white border border-slate-200 rounded-xl space-y-1">
                    <div class="font-bold text-indigo-900">📌 固定スタッフ（Fixed Staff）</div>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        各担当班に専任として事前配置されるメンバーです。班の専門業務を継続担当するため、他班への一時応援派遣候補（流動可能プール）からは原則除外され、現場体制を安定維持します。
                    </p>
                </div>
                <div class="p-3.5 bg-white border border-slate-200 rounded-xl space-y-1">
                    <div class="font-bold text-amber-900">🚐 本部応援メンバー（Temporary HQ Dispatch）</div>
                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        本部待機プールや流動可メンバーから、欠員・混雑発生中の班へ一時的に派遣される応援人員です。派遣中は応援先の班長コンソールと本人のマイシフトにバナー表示され、帰任操作で元の所属班へ戻ります。
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px] text-slate-600">
                <span class="font-bold text-slate-800">ヘッダー出力PDF:</span>
                <span class="px-2 py-0.5 rounded bg-white border border-slate-200">🖨️ 体制PDF（担当班体制一覧）</span>
                <span class="px-2 py-0.5 rounded bg-white border border-slate-200">📄 配置表PDF（A4横・班別人員配置＆応援）</span>
                <span class="px-2 py-0.5 rounded bg-white border border-slate-200">📋 全班点呼表PDF（1班1ページ）</span>
            </div>
        </div>
    </div>

    <!-- 3.4 資機材手配・レンタル -->
    <div class="pt-4 border-t border-slate-200 space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">🧮 3.4 資機材手配・レンタル（年次必要数・在庫／レンタル数量・料金）</h3>
            <div class="flex items-center gap-2 font-mono text-xs">
                <a href="{{ route('equipments.requirements.index') }}" class="text-indigo-600 hover:underline">/equipments/requirements ↗</a>
                <a href="{{ route('equipments.rentals.index') }}" class="text-indigo-600 hover:underline">/equipments/rentals ↗</a>
            </div>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '17_equipment_requirements.png',
            'alt' => '年次 資機材必要数・在庫管理画面の実画面キャプチャ',
            'caption' => '年次 資機材必要数・在庫管理 (/equipments/requirements)',
            'windowTitle' => '【実画面】年次 資機材必要数・在庫管理 (/equipments/requirements)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="p-3.5 bg-amber-50/70 border border-amber-200 rounded-xl space-y-1">
                <div class="font-bold text-amber-950">🔄 年次必要数・在庫</div>
                <p class="text-[11px] text-amber-900 leading-relaxed">上部グローバルバーで選択中の開催回次ごとに、ブース・設備マスター＋カラーコーン配置図の自動算定結果を反映し、在庫数・持込数・過不足を確認できます。</p>
            </div>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">💴 レンタル数量・料金</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">開催回次別のレンタル手配数量・適用単価・諸経費・消費税を管理し、見積内訳書PDF/CSVを出力できます。永続的な品目マスターは「マスター・設定 &gt; 機材・拠点・会場」で保守します。</p>
            </div>
        </div>
    </div>
</section>
