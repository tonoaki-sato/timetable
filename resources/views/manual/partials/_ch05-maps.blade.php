<!-- ========================================== -->
<!-- 第5章: 会場図面・統合白地図・来場者マップ -->
<!-- ========================================== -->
<section id="sec-maps" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div>
        <div class="flex items-center space-x-2 text-emerald-600 font-bold text-xs uppercase tracking-wider mb-1">
            <span>Chapter 05</span>
            <span>•</span>
            <span>Booth Masters, Site Maps &amp; Visitor Maps</span>
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">第5章 会場図面・統合白地図・来場者マップ</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
            開催回次単位のブース・設備マスター台帳を土台として、高精細ベクターの<strong>統合白地図エディタ（3種）</strong>と、配布用チラシに直結する<strong>宿場まつり来場者向けマップ</strong>を作成・PDF出力します。
        </p>
    </div>

    <!-- 5.1 ブース・設備マスター台帳 -->
    <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div class="space-y-1">
            <h3 class="text-sm font-bold text-slate-900">🗂️ 5.1 ブース・設備マスター台帳（開催回次単位）</h3>
            <p class="text-[11px] text-slate-600 leading-relaxed">
                出店ブース・キッチンカー・本陣・給水設備・トイレ・ごみ集積場などの基本情報（種別・寸法・必要機材・設営区分）を登録します。過去回次からの一括コピーにも対応しています。
            </p>
        </div>
        <a href="{{ route('booth-facility-masters.index') }}" class="shrink-0 px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-indigo-700 font-bold hover:border-indigo-400 transition">
            台帳を開く ↗
        </a>
    </div>

    <!-- 5.2 統合白地図エディタ（3種） -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">🗺️ 5.2 統合白地図エディタ（3種図面 × A3 1/400 ベクターPDF）</h3>
            <a href="{{ route('site-maps.index') }}" class="font-mono text-xs text-indigo-600 hover:underline">/site-maps ↗</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            @foreach($siteMapTypes as $mapType)
                <div class="p-4 bg-white border border-slate-200 rounded-xl space-y-2 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $mapType->badgeClasses() }}">
                            {{ $mapType->icon() }} {{ $mapType->shortLabel() }}
                        </span>
                    </div>
                    <h4 class="font-bold text-slate-900 text-xs">{{ $mapType->label() }}</h4>
                    <p class="text-[11px] text-slate-600 leading-relaxed">{{ $mapType->description() }}</p>
                </div>
            @endforeach
        </div>

        @include('manual.partials._screenshot', [
            'image' => '15_site_map_editor.png',
            'alt' => '統合白地図エディタ実画面キャプチャ',
            'caption' => '統合白地図エディタ (/site-maps/{id}/editor)',
            'windowTitle' => '【実画面】統合白地図エディタ（3ペインCADベクター編集）',
        ])

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="p-3.5 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-1">
                <div class="font-bold text-indigo-950">🎪 ブース・設備配置図の特長</div>
                <p class="text-[11px] text-indigo-900 leading-relaxed">自動吸着・一括整列・個別カラー上書き・回転に対応。給水設備を中心とした<strong>20m衛生圏チェック</strong>円を表示でき、保健所提出図面としてA3 1/400 PDFで出力します。</p>
            </div>
            <div class="p-3.5 bg-amber-50/70 border border-amber-200 rounded-xl space-y-1">
                <div class="font-bold text-amber-950">🔺 カラーコーン配置図の特長</div>
                <p class="text-[11px] text-amber-900 leading-relaxed">カラーコーン・コーンバー・バリケードを白地図上に連続線・個別配置できます。配置総数は<strong>年次 資機材必要数・在庫管理</strong>へ自動連動し、発注漏れの防止に役立ちます。</p>
            </div>
            <div class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-xl space-y-1">
                <div class="font-bold text-emerald-950">🚚 搬入・搬出経路図の特長</div>
                <p class="text-[11px] text-emerald-900 leading-relaxed">倉庫・駐車場・集積拠点をスナップして移動経路（移動順・方向・積載機材・注意点）を作図。逆ルート複製や凡例表付きの<strong>A3 1枚完結PDF</strong>を現場配布できます。</p>
            </div>
        </div>

        <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2 text-xs">
            <div class="font-bold text-slate-900">⌨️ 統合白地図エディタ 共通機能＆ショートカット</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-[11px] text-slate-600">
                <div><strong>💬 吹き出し・独立メモ:</strong> 全3種図面共通で注意書き・集合指示を任意位置に配置可能。</div>
                <div><strong>🗺️ パン移動 &amp; 範囲選択:</strong> 空白ドラッグ（描画中は <code class="font-mono bg-white px-1 rounded">Space</code>+ドラッグ）で移動、<code class="font-mono bg-white px-1 rounded">Shift</code>+ドラッグで複数選択。</div>
                <div><strong>↩ 編集操作:</strong> <code class="font-mono bg-white px-1 rounded">Ctrl+Z</code> / <code class="font-mono bg-white px-1 rounded">Ctrl+Y</code> で元に戻す・やり直し、<code class="font-mono bg-white px-1 rounded">Ctrl+D</code> で複製、<code class="font-mono bg-white px-1 rounded">R</code> で回転。</div>
            </div>
        </div>
    </div>

    <!-- 5.3 来場者向けマップ -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="px-2 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold uppercase tracking-wider">New Module</span>
                <h3 class="text-base sm:text-lg font-black text-slate-900 mt-1">🗾 5.3 宿場まつり来場者向けマップ</h3>
            </div>
            <a href="{{ route('visitor-maps.index') }}" class="font-mono text-xs text-indigo-600 hover:underline">/visitor-maps ↗</a>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '16_visitor_map_editor.png',
            'alt' => '来場者マップエディタ実画面キャプチャ',
            'caption' => '来場者マップエディタ (/visitor-maps/{id}/editor)',
            'windowTitle' => '【実画面】来場者マップエディタ（表裏北南・同期・整列）',
        ])

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-slate-900">表裏編集＆急な変更対応ツール</h4>
                <ul class="list-disc list-inside text-[11px] text-slate-600 space-y-1 leading-relaxed">
                    <li>表面（北側）／裏面（南側）の切替、ベース地図・キャラクター画像の差し替えに対応。</li>
                    <li><strong>🔄 会場配置・白地図と同期:</strong> 差分プレビューを確認して出店・施設情報を一括取り込み。</li>
                    <li><strong>吸着・重なり防止／📐 整列・重なり解消／⇄ 2スポット位置入替／🔢 連番整理／↩ 元に戻す／🕒 更新日時挿入</strong>を標準搭載。</li>
                </ul>
            </div>
            <div class="p-4 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-1.5">
                <h4 class="font-bold text-indigo-950">テンプレート・仕上がり確認・PDF出力</h4>
                <ul class="list-disc list-inside text-[11px] text-indigo-900 space-y-1 leading-relaxed">
                    <li>用紙サイズ <strong>A3 / B4 / A4 横</strong> に対応し、レイアウトテンプレート（両面北南5列／マップ囲み6列／上下分割4列）と連動。</li>
                    <li>「👁️ 仕上がり確認」プレビューで印刷バランスをチェックしてからベクターPDFを出力。</li>
                    <li>過去マップの複製機能により、翌年版の立ち上げも数秒で完了します。</li>
                </ul>
            </div>
        </div>
    </div>
</section>
