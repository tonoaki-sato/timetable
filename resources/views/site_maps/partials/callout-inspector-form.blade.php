@php
    $colorThemes = \App\Enums\SiteMapCalloutColor::cases();
@endphp

<div class="flex-1 overflow-y-auto p-3 space-y-3">
    <div class="p-2 bg-amber-50/70 border border-amber-200 rounded-lg space-y-1.5">
        <div class="grid grid-cols-2 gap-1 bg-white/80 p-0.5 rounded-lg border border-amber-200">
            <button type="button" id="btn-callout-type-leader" data-callout-show-leader="1"
                class="callout-leader-toggle-btn py-1 px-1.5 rounded-md text-[11px] font-bold bg-amber-600 text-white shadow-2xs transition cursor-pointer">
                💬 吹き出し
            </button>
            <button type="button" id="btn-callout-type-note" data-callout-show-leader="0"
                class="callout-leader-toggle-btn py-1 px-1.5 rounded-md text-[11px] font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                📝 独立メモ
            </button>
        </div>
        <div id="insp-callout-mode-hint" class="text-[10px] text-slate-600">
            枠と引出線先端(●)を独立ドラッグ可能
        </div>
    </div>

    <div id="insp-callout-target-wrap" class="hidden p-2 bg-slate-50 border border-slate-200 rounded-lg flex items-center justify-between gap-2 text-[11px]">
        <span id="insp-callout-target-label" class="text-slate-700 font-bold truncate">対象へ追従中</span>
        <button type="button" id="btn-callout-unlink" class="text-red-600 hover:underline font-bold cursor-pointer shrink-0">紐づけ解除</button>
    </div>

    <div>
        <label for="insp-callout-title" class="block text-[11px] font-bold text-slate-700 mb-1">見出し（任意）</label>
        <input type="text" id="insp-callout-title" maxlength="80" placeholder="例: 搬入・設置上の注意"
            class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-indigo-500">
    </div>

    <div>
        <label for="insp-callout-body" class="block text-[11px] font-bold text-slate-700 mb-1">本文（改行可・ダブルクリックでも編集可） <span class="text-red-500">*</span></label>
        <textarea id="insp-callout-body" rows="3" maxlength="500"
            class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-indigo-500"></textarea>
    </div>

    <div>
        <span class="block text-[11px] font-bold text-slate-700 mb-1">配色テーマ</span>
        <div class="grid grid-cols-2 gap-1.5">
            @foreach($colorThemes as $cTheme)
                <button type="button"
                    data-insp-callout-color="{{ $cTheme->value }}"
                    class="insp-callout-color-btn py-1 px-2 rounded-lg text-[11px] font-bold border cursor-pointer transition {{ $cTheme->badgeClasses() }}">
                    {{ $cTheme->label() }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-3 gap-1.5">
        <div>
            <label for="insp-callout-font-size" class="block text-[10px] font-bold text-slate-700 mb-0.5">文字pt</label>
            <input type="number" id="insp-callout-font-size" step="0.5" min="3" max="24" placeholder="自動"
                class="w-full px-1.5 py-1 text-xs font-mono bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>
        <div>
            <label for="insp-callout-width" class="block text-[10px] font-bold text-slate-700 mb-0.5">幅(pt)</label>
            <input type="number" id="insp-callout-width" step="2" min="20" max="300"
                class="w-full px-1.5 py-1 text-xs font-mono bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>
        <div>
            <label for="insp-callout-height" class="block text-[10px] font-bold text-slate-700 mb-0.5">高さ(pt)</label>
            <input type="number" id="insp-callout-height" step="2" min="12" max="200"
                class="w-full px-1.5 py-1 text-xs font-mono bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-indigo-500">
        </div>
    </div>
</div>

<div class="p-3 border-t border-slate-200 bg-slate-50 shrink-0">
    <button type="button" id="btn-callout-delete"
        class="w-full py-1.5 px-3 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-xl font-bold transition cursor-pointer">
        🗑️ この吹き出し・メモを削除
    </button>
</div>
