<!-- ========================================== -->
<!-- 第4章: ござ市運営ライフサイクル -->
<!-- ========================================== -->
<section id="sec-goza" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div>
        <div class="flex items-center space-x-2 text-orange-600 font-bold text-xs uppercase tracking-wider mb-1">
            <span>Chapter 04</span>
            <span>•</span>
            <span>Goza Market Lifecycle</span>
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">第4章 ござ市運営ライフサイクル（申込・審査・当日受付・事後精算）</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
            ござ市は開催回次単位（運行日切替なし）で、<strong>料金設定 → 申込・28項目CSV取込 → 審査・一覧確認 → 当日受付・7種帳票・事案記録 → 事後精算・年度評価確定</strong>までを一気通貫で管理します。
        </p>
    </div>

    <!-- ライフサイクルフロー -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs text-center">
        <a href="{{ route('goza.pricing.index') }}" class="p-3 rounded-xl bg-slate-50 border border-slate-200 hover:border-orange-300 transition space-y-1">
            <div class="text-lg">💴</div>
            <div class="font-bold text-slate-900">1. 料金・単価</div>
            <div class="text-[10px] text-slate-500">随時改定・保護</div>
        </a>
        <a href="{{ route('goza.applications.index') }}" class="p-3 rounded-xl bg-orange-50/70 border border-orange-200 hover:border-orange-400 transition space-y-1">
            <div class="text-lg">📝</div>
            <div class="font-bold text-orange-950">2. 申込・審査</div>
            <div class="text-[10px] text-orange-700">28項目CSV取込</div>
        </a>
        <a href="{{ route('goza.roster.index') }}" class="p-3 rounded-xl bg-slate-50 border border-slate-200 hover:border-orange-300 transition space-y-1">
            <div class="text-lg">📋</div>
            <div class="font-bold text-slate-900">3. 出店一覧</div>
            <div class="text-[10px] text-slate-500">機材・料金横展開</div>
        </a>
        <a href="{{ route('goza.checkin.index') }}" class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 hover:border-emerald-400 transition space-y-1">
            <div class="text-lg">🧾</div>
            <div class="font-bold text-emerald-950">4. 当日受付・事案</div>
            <div class="text-[10px] text-emerald-700">7種帳票・事後転記</div>
        </a>
        <a href="{{ route('goza.settlement.index') }}" class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200 hover:border-indigo-400 transition space-y-1 col-span-2 sm:col-span-1">
            <div class="text-lg">📊</div>
            <div class="font-bold text-indigo-950">5. 事後精算・評価</div>
            <div class="text-[10px] text-indigo-700">次回審査へ引継</div>
        </a>
    </div>

    <!-- 4.1 料金・申込・CSV取込・審査 -->
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">📝 4.1 申込台帳・28項目Web申込CSV取込・審査</h3>
            <div class="flex items-center gap-2 font-mono text-xs">
                <a href="{{ route('goza.applications.index') }}" class="text-indigo-600 hover:underline">/goza/applications ↗</a>
                <a href="{{ route('goza.applications.import') }}" class="text-indigo-600 hover:underline">/import ↗</a>
            </div>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '13_goza_applications.png',
            'alt' => 'ござ市 申込・審査画面の実画面キャプチャ',
            'caption' => 'ござ市 申込・審査 (/goza/applications)',
            'windowTitle' => '【実画面】ござ市 申込・審査 (/goza/applications)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">💴 料金・貸出単価マスター</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    <a href="{{ route('goza.pricing.index') }}" class="text-indigo-600 underline">料金・貸出単価設定</a>で出店料（加盟店1区画目・2区画目以降・一般）、貸出品、当日販売品（追加ゴミ袋等）を随時改定できます。過去の確定申込は当時単価がスナップショット保護されます。
                </p>
            </div>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">📤 28項目CSV取込＆クレンジング</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    UTF-8 BOM / Shift-JIS の28項目Web申込CSVを取り込み、解析プレビューで<strong>重複防止・テスト行除外・誤入力検知・既存出店者名寄せ</strong>を確認したうえで一括登録します。
                </p>
            </div>
            <div class="p-3.5 bg-orange-50/70 border border-orange-200 rounded-xl space-y-1">
                <div class="font-bold text-orange-950">✅ 審査・通知＆出店一覧</div>
                <p class="text-[11px] text-orange-900 leading-relaxed">
                    要注意フラグや過去評価を確認しながら個別・一括審査できます。確定後は<a href="{{ route('goza.roster.index') }}" class="text-indigo-600 underline">出店・機材・料金一覧</a>で貸出機材数量の横展開と請求金額を確認しPDF出力します。
                </p>
            </div>
        </div>
    </div>

    <!-- 4.2 当日受付・7種帳票・インシデント記録 -->
    <div class="pt-4 border-t border-slate-200 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">🧾 4.2 当日受付・現金集金・現場用7種帳票＆インシデント記録</h3>
            <div class="flex items-center gap-2 font-mono text-xs">
                <a href="{{ route('goza.checkin.index') }}" class="text-indigo-600 hover:underline">/goza/checkin ↗</a>
                <a href="{{ route('goza.incidents.index') }}" class="text-indigo-600 hover:underline">/goza/incidents ↗</a>
            </div>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '14_goza_checkin.png',
            'alt' => 'ござ市 当日受付・集金画面の実画面キャプチャ',
            'caption' => 'ござ市 当日受付・集金 (/goza/checkin)',
            'windowTitle' => '【実画面】ござ市 当日受付・集金 (/goza/checkin)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-4 bg-emerald-50/70 border border-emerald-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-emerald-950">🖨️ 開催回次一括の現場PDFチェックシート・提出帳票</h4>
                <ul class="list-disc list-inside text-[11px] text-emerald-900 space-y-1 leading-relaxed">
                    <li>出店許可証 一括出力（ブース掲示用）</li>
                    <li>保健所提出用 食品衛生・出店者明細一覧</li>
                    <li>① 当日受付・現金集金チェックシート（レジ突合表付き）</li>
                    <li>② 備品貸出・返却チェックシート</li>
                    <li>③ 設営確認巡回チェックシート</li>
                    <li>④ 追加ゴミ袋販売・現金受領チェックシート</li>
                    <li>受付台帳 CSV エクスポート</li>
                </ul>
            </div>
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-slate-900">🚨 事後一括転記＆インシデント記録</h4>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    イベント終了後に紙チェックシートを見ながら、1日目・2日目の出欠・現金集金・当日追加販売を1画面でまとめて転記・保存できます。
                </p>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    開催中に発生した白線はみ出し陳列・破損・未返却・ルール違反等は<a href="{{ route('goza.incidents.index') }}" class="text-indigo-600 underline font-bold">インシデント記録</a>の定型入力ボタンを使って素早く記録しておくと、事後の年度評価判定にそのまま活用できます。
                </p>
            </div>
        </div>
    </div>

    <!-- 4.3 事後精算・年度評価確定 -->
    <div class="pt-4 border-t border-slate-200 space-y-2 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">📊 4.3 事後精算・年度評価確定</h3>
            <a href="{{ route('goza.settlement.index') }}" class="font-mono text-xs text-indigo-600 hover:underline">/goza/settlement ↗</a>
        </div>
        <div class="p-4 bg-indigo-50/60 border border-indigo-200 rounded-xl grid grid-cols-1 md:grid-cols-2 gap-3 text-indigo-950">
            <div class="space-y-1">
                <div class="font-bold">収支集計サマリー &amp; CSV出力</div>
                <p class="text-[11px] text-indigo-900 leading-relaxed">
                    契約確定額合計（出店料＋備品レンタル料）、現金総収入（本体集金＋当日追加販売）、未収差額を自動集計し、経理確認用CSVをダウンロードできます。
                </p>
            </div>
            <div class="space-y-1">
                <div class="font-bold">年度評価確定（次回募集の審査へ自動引継）</div>
                <p class="text-[11px] text-indigo-900 leading-relaxed">
                    各出店者に <strong>○ 良好</strong> ／ <strong>● 普通</strong> ／ <strong>★ 要注意</strong> の評価を一括保存できます。記録された評価は次回開催時の申込・審査画面へそのまま引き継がれます。
                </p>
            </div>
        </div>
    </div>
</section>
