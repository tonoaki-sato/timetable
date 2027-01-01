@php
    $editorPayloadJson = json_encode($editorPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp

<!-- 設定データ保持ノード（CSP準拠・JSからdataset参照） -->
<div id="breakdown-group-editor-config" class="hidden" data-payload="{{ $editorPayloadJson }}"></div>

<!-- 削除共通フォーム -->
<form id="form-breakdown-group-delete" method="POST" action="" class="hidden">
    @csrf
    @method('DELETE')
</form>

<!-- 1. グループ一覧管理モーダル -->
<div id="modal-breakdown-group-manager" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[88vh] flex flex-col overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center space-x-1.5">
                    <span>⚙️</span>
                    <span>内訳表 グループ設定（{{ $edition->name }}）</span>
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    各グループにブース・設備マスターを所属させ、「個別展開」または「1列合算」を選択できます。
                </p>
            </div>
            <button type="button" data-close-modal="modal-breakdown-group-manager"
                class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-200 text-slate-500 font-bold cursor-pointer">
                ✕
            </button>
        </div>

        <div class="p-4 overflow-y-auto flex-1 space-y-3">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                <button type="button" id="btn-open-new-group"
                    class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs">
                    ➕ グループを追加
                </button>
                <span class="text-[11px] text-slate-500">左端のハンドル（⋮⋮）をドラッグして並び替え</span>
            </div>

            <div id="breakdown-groups-list" class="space-y-2">
                @forelse($editorPayload['groups'] as $group)
                    <div class="border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white flex flex-wrap items-center justify-between gap-2 breakdown-group-row"
                        data-group-id="{{ $group['id'] }}"
                        draggable="true">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="drag-handle cursor-grab active:cursor-grabbing text-slate-400 hover:text-indigo-600 select-none font-bold text-sm px-0.5" title="ドラッグして並び替え">⋮⋮</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded border text-[10px] font-bold whitespace-nowrap {{ $group['display_mode_badge'] }}">
                                {{ $group['display_mode_label'] }}
                            </span>
                            <span class="font-bold text-slate-900 text-xs">
                                {{ $group['sub_label'] !== '' ? $group['sub_label'] . ' / ' : '' }}{{ $group['name'] }}
                            </span>
                            <span class="text-[11px] text-slate-500">{{ $group['source_summary'] }}</span>
                            @if($group['display_mode'] === 'expand' && $group['show_summary_column'])
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold">計列あり</span>
                            @endif
                            @if(! $group['is_visible'])
                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">非表示</span>
                            @endif
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" class="btn-edit-group inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                data-group-id="{{ $group['id'] }}">
                                <span>✏️</span>
                                <span>編集</span>
                            </button>
                            <button type="button" class="btn-delete-group inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                data-delete-url="{{ $group['destroy_url'] }}"
                                data-label="{{ $group['name'] }}">
                                <span>🗑️</span>
                                <span>削除</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="border border-dashed border-slate-300 rounded-xl p-6 text-center text-xs text-slate-500">
                        グループがまだ登録されていません。「➕ グループを追加」から作成してください。
                    </div>
                @endforelse
            </div>
        </div>

        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
            <button type="button" data-close-modal="modal-breakdown-group-manager"
                class="px-4 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition cursor-pointer">
                閉じる
            </button>
        </div>
    </div>
</div>

<!-- 2. グループ作成・編集モーダル（特大・左右2カラム独立スクロール） -->
<div id="modal-breakdown-group-form" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
    <div class="w-[95vw] max-w-6xl h-[90vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
        <form id="form-breakdown-group" method="POST" action="{{ route('equipments.rentals.breakdown.groups.store') }}" class="h-full flex flex-col">
            @csrf
            <input type="hidden" name="_method" id="group-form-method" value="POST">
            <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
            <div id="group-items-hidden-inputs" class="hidden"></div>

            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
                <h3 id="group-form-title" class="text-sm font-bold text-slate-900">グループを追加</h3>
                <button type="button" data-close-modal="modal-breakdown-group-form"
                    class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-200 text-slate-500 font-bold cursor-pointer">✕</button>
            </div>

            <div class="p-5 overflow-y-auto lg:overflow-hidden flex-1 min-h-0 flex flex-col gap-4 text-xs">
                <div class="shrink-0 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label for="group-sub-label" class="block font-bold text-slate-700 mb-1">上段見出し（任意）</label>
                            <input type="text" id="group-sub-label" name="sub_label" maxlength="100"
                                placeholder="例: ◆全体 / ◆特設 / 実行委員会"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="group-name" class="block font-bold text-slate-700 mb-1">グループ名・下段見出し <span class="text-rose-600">*</span></label>
                            <input type="text" id="group-name" name="name" required maxlength="100"
                                placeholder="例: 北川駐車場 / 保守(設備管理) / 本陣等"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="group-display-mode" class="block font-bold text-slate-700 mb-1">表示方式 <span class="text-rose-600">*</span></label>
                            <select id="group-display-mode" name="display_mode" required
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach($editorPayload['display_modes'] as $mode)
                                    <option value="{{ $mode['value'] }}">{{ $mode['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="group-aggregation-mode-wrap">
                            <label for="group-aggregation-mode" class="block font-bold text-slate-700 mb-1">集計方式</label>
                            <select id="group-aggregation-mode" name="aggregation_mode"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach($editorPayload['aggregation_modes'] as $agg)
                                    <option value="{{ $agg['value'] }}">{{ $agg['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-x-5 gap-y-2">
                        <label id="group-show-summary-wrap" class="inline-flex items-center space-x-2 cursor-pointer">
                            <input type="hidden" name="show_summary_column" value="0">
                            <input type="checkbox" id="group-show-summary" name="show_summary_column" value="1" checked
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="font-semibold text-slate-700">先頭に「グループ計」列を表示</span>
                        </label>
                        <label class="inline-flex items-center space-x-2 cursor-pointer">
                            <input type="hidden" name="auto_include_goza" value="0">
                            <input type="checkbox" id="group-auto-goza" name="auto_include_goza" value="1"
                                class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            <span class="font-semibold text-slate-700">ござ市区分全件を自動対象にする（{{ $editorPayload['goza_count'] }}件）</span>
                        </label>
                        <label class="inline-flex items-center space-x-2 cursor-pointer">
                            <input type="hidden" name="is_visible" value="0">
                            <input type="checkbox" id="group-is-visible" name="is_visible" value="1" checked
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="font-semibold text-slate-700">内訳表・PDFに表示</span>
                        </label>
                    </div>

                    <!-- ござ市自動対象案内 -->
                    <div id="group-goza-auto-info" class="hidden px-3.5 py-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px]">
                        当該開催回次の「ござ市」区分ブース全件を自動的に集計対象（1列合算）にします。個別選択は不要です。複数日開催時の二重計上を防ぐため、集計方式は「開催日ピーク最大値」を推奨します。
                    </div>
                </div>

                <!-- 左右2カラム 所属アイテム選択・並び替え・個別設定ワークスペース -->
                <div id="group-items-workspace" class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 gap-4 border-t border-slate-200 pt-3">
                    <!-- 左ペイン: ブース・設備マスターから選択・追加 -->
                    <div id="group-masters-panel" class="lg:col-span-5 flex flex-col min-h-0 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 shrink-0">
                            <label for="group-master-search" class="font-bold text-slate-800">ブース・設備マスターから選択・追加</label>
                            <input type="text" id="group-master-search" placeholder="名称・出展者・エリア・区分で絞り込み..."
                                class="px-2.5 py-1 border border-slate-300 rounded-lg text-[11px] w-full sm:w-56 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div id="group-masters-list" class="max-h-64 lg:max-h-none lg:flex-1 lg:min-h-0 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100 bg-white"></div>
                    </div>

                    <!-- 右ペイン: 選択中のアイテム（ドラッグ並び替え・個別設定） -->
                    <div id="group-selected-items-section" class="lg:col-span-7 flex flex-col min-h-0 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 shrink-0">
                            <div class="font-bold text-slate-800">
                                選択中のアイテム（<span id="group-selected-items-count">0</span>件）
                            </div>
                            <span id="group-selected-items-hint" class="text-[11px] text-slate-500">
                                左端のハンドル（⋮⋮）をドラッグして列の並び順を変更できます
                            </span>
                        </div>
                        <div id="group-selected-items-list" class="max-h-72 lg:max-h-none lg:flex-1 lg:min-h-0 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100 bg-slate-50/40"></div>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end gap-2 shrink-0">
                <button type="button" data-close-modal="modal-breakdown-group-form"
                    class="px-4 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold cursor-pointer">
                    キャンセル
                </button>
                <button type="submit"
                    class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold cursor-pointer">
                    保存する
                </button>
            </div>
        </form>
    </div>
</div>
