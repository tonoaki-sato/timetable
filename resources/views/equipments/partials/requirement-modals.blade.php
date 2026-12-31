<!-- モーダル1: 閲覧専用詳細モーダル -->
<div id="modal-equipment-requirement-detail" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="equipment-requirement-detail-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full sm:max-w-2xl rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden my-auto">
            <!-- ヘッダー（固定） -->
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                <h3 id="equipment-requirement-detail-title" class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                    <span>🧮</span>
                    <span>年次 資機材必要数・在庫 詳細</span>
                </h3>
                <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                    <span class="sr-only">閉じる</span>
                    <span class="text-lg leading-none">✕</span>
                </button>
            </div>

            <!-- 本文（スクロール可能・情報確認専用） -->
            <div class="p-4 sm:p-6 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                <!-- 基本情報 -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5">
                    <div class="sm:col-span-2 flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <span class="text-slate-400 block text-[11px]">品名</span>
                            <span id="detail-req-name" class="font-bold text-slate-900 text-sm block mt-0.5">—</span>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-slate-400 block text-[11px]">資材管理コード</span>
                            <span id="detail-req-code" class="inline-block font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-white border border-slate-300 text-slate-700 mt-0.5">—</span>
                        </div>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">区分</span>
                        <span id="detail-req-type" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border bg-slate-100 text-slate-700 border-slate-200 mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">規格・寸法</span>
                        <span id="detail-req-spec" class="font-mono font-bold text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">保管場所 / 手配先</span>
                        <span id="detail-req-storage" class="font-bold text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div id="detail-req-owner-row" class="hidden">
                        <span class="text-slate-400 block text-[11px]">所有者（スタッフ）</span>
                        <span id="detail-req-owner" class="font-bold text-amber-900 block mt-0.5">—</span>
                    </div>
                </div>

                <!-- 年次数量サマリー -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div class="bg-white border border-slate-200 rounded-xl p-3">
                        <span class="text-slate-400 block text-[10px] font-bold">自動算定</span>
                        <span id="detail-req-auto-qty" class="font-mono font-bold text-slate-800 text-sm block mt-0.5">—</span>
                        <span id="detail-req-auto-sub" class="text-[10px] text-slate-500 block mt-0.5"></span>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-xl p-3">
                        <span class="text-slate-400 block text-[10px] font-bold">必要数量</span>
                        <span id="detail-req-required-qty" class="font-mono font-bold text-indigo-800 text-sm block mt-0.5">—</span>
                        <span id="detail-req-required-source" class="text-[10px] text-slate-500 block mt-0.5"></span>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-xl p-3">
                        <span id="detail-req-supply-label" class="text-slate-400 block text-[10px] font-bold">在庫数</span>
                        <span id="detail-req-supply-qty" class="font-mono font-bold text-slate-800 text-sm block mt-0.5">—</span>
                    </div>
                    <div class="bg-white border border-slate-200 rounded-xl p-3">
                        <span class="text-slate-400 block text-[10px] font-bold">過不足</span>
                        <span id="detail-req-balance" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border bg-slate-50 text-slate-400 border-slate-200 mt-1">—</span>
                    </div>
                </div>

                <!-- レンタル参考単価（レンタル機材のみ） -->
                <div id="detail-req-rental-section" class="hidden border border-sky-200 bg-sky-50/50 rounded-xl p-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <span class="text-sky-700 block text-[11px] font-bold">現行参考単価（税抜）</span>
                            <span id="detail-req-rental-unit-price" class="font-mono font-bold text-slate-900 text-sm block mt-0.5">—</span>
                        </div>
                        <div>
                            <span class="text-sky-700 block text-[11px] font-bold">概算金額（税抜）</span>
                            <span id="detail-req-rental-subtotal" class="font-mono font-bold text-slate-900 text-sm block mt-0.5">—</span>
                        </div>
                    </div>
                </div>

                <!-- 年次メモ -->
                <div>
                    <span class="text-slate-600 block text-[11px] mb-1 font-bold">📝 年次メモ</span>
                    <div id="detail-req-edition-notes" class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-slate-700 leading-relaxed whitespace-pre-wrap max-h-40 overflow-y-auto">—</div>
                </div>

                <!-- 自動算定の内訳 -->
                <div>
                    <span class="text-slate-600 block text-[11px] mb-1.5 font-bold">📐 自動算定の内訳</span>
                    <div id="detail-req-breakdowns" class="space-y-1.5 max-h-48 overflow-y-auto text-[11px]"></div>
                </div>

                <!-- 機材マスター仕様・注意事項メモ（登録時のみ表示） -->
                <div id="detail-req-master-description-section" class="hidden">
                    <span class="text-slate-600 block text-[11px] mb-1 font-bold">🔧 機材マスター仕様・注意事項</span>
                    <div id="detail-req-master-description" class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-slate-700 leading-relaxed whitespace-pre-wrap max-h-36 overflow-y-auto"></div>
                </div>
            </div>

            <!-- フッター（固定・閲覧専用のため閉じるボタンのみ） -->
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end shrink-0">
                <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">
                    閉じる
                </x-ui.button>
            </div>
        </div>
    </div>
</div>

@if($canEdit)
    @php
        $hasEditModalErrors = $errors->any() && filled(old('_edit_form_action'));
    @endphp
    <!-- モーダル2: 個別編集モーダル（数量・在庫/持込・年次メモ） -->
    <div id="modal-equipment-requirement-edit"
        class="hidden fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="equipment-requirement-edit-title"
        data-reopen-on-error="{{ $hasEditModalErrors ? '1' : '0' }}"
        data-old-action="{{ old('_edit_form_action', '') }}"
        data-old-equipment-id="{{ old('_edit_equipment_id', '') }}"
        data-old-type="{{ old('_edit_equipment_type', '') }}"
        data-old-name="{{ old('_edit_equipment_name', '') }}"
        data-old-code="{{ old('_edit_equipment_code', '') }}"
        data-old-spec="{{ old('_edit_equipment_spec', '') }}"
        data-old-unit="{{ old('_edit_equipment_unit', '個') }}"
        data-old-auto-qty="{{ old('_edit_auto_qty', '0') }}">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
        <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
            <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden my-auto">
                <form id="form-equipment-requirement-edit"
                    method="POST"
                    action="{{ old('_edit_form_action', '') }}"
                    class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="festival_edition_id" value="{{ $selectedEdition->id }}">
                    @if($onlyNeeded)
                        <input type="hidden" name="only_needed" value="1">
                    @endif
                    <input type="hidden" id="edit_meta_form_action" name="_edit_form_action" value="{{ old('_edit_form_action', '') }}">
                    <input type="hidden" id="edit_meta_equipment_id" name="_edit_equipment_id" value="{{ old('_edit_equipment_id', '') }}">
                    <input type="hidden" id="edit_meta_equipment_type" name="_edit_equipment_type" value="{{ old('_edit_equipment_type', '') }}">
                    <input type="hidden" id="edit_meta_equipment_name" name="_edit_equipment_name" value="{{ old('_edit_equipment_name', '') }}">
                    <input type="hidden" id="edit_meta_equipment_code" name="_edit_equipment_code" value="{{ old('_edit_equipment_code', '') }}">
                    <input type="hidden" id="edit_meta_equipment_spec" name="_edit_equipment_spec" value="{{ old('_edit_equipment_spec', '') }}">
                    <input type="hidden" id="edit_meta_equipment_unit" name="_edit_equipment_unit" value="{{ old('_edit_equipment_unit', '個') }}">
                    <input type="hidden" id="edit_meta_auto_qty" name="_edit_auto_qty" value="{{ old('_edit_auto_qty', '0') }}">

                    <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                        <h3 id="equipment-requirement-edit-title" class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                            <span>✏️</span>
                            <span>年次数量・在庫・メモの編集</span>
                        </h3>
                        <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                            <span class="sr-only">閉じる</span>
                            <span class="text-lg leading-none">✕</span>
                        </button>
                    </div>

                    <div class="p-4 sm:p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                        <!-- 対象品目（参照のみ） -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span id="edit-req-name" class="font-bold text-slate-900 text-sm">—</span>
                                <span id="edit-req-type" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border bg-slate-100 text-slate-700 border-slate-200">—</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                <span>コード: <strong id="edit-req-code" class="font-mono text-slate-700">—</strong></span>
                                <span>規格: <strong id="edit-req-spec" class="font-mono text-slate-700">—</strong></span>
                                <span>自動算定: <strong id="edit-req-auto-qty" class="font-mono text-slate-700">0</strong></span>
                            </div>
                        </div>

                        <!-- 他行の未保存インライン変更警告 -->
                        <div id="edit-req-dirty-warning" class="hidden p-2.5 rounded-lg border border-amber-300 bg-amber-50 text-amber-800 text-[11px] leading-relaxed">
                            ⚠️ 一覧の他の行に未保存の数量変更があります。このモーダルで保存すると画面が再読み込みされ、他行の未保存入力は破棄されます。
                        </div>

                        <!-- 数量入力 -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="edit_req_required_quantity" class="block font-bold text-slate-700 mb-1">
                                    必要数量（空欄で自動算定）
                                </label>
                                <div class="flex items-center space-x-1.5">
                                    <input type="number"
                                        id="edit_req_required_quantity"
                                        name="required_quantity"
                                        value="{{ old('required_quantity') }}"
                                        min="0"
                                        max="99999"
                                        class="w-full px-3 py-2 text-right font-mono font-bold bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <span id="edit-req-unit-required" class="text-slate-500 shrink-0">個</span>
                                </div>
                            </div>

                            <div id="edit-req-stock-field" class="hidden">
                                <label for="edit_req_stock_quantity" class="block font-bold text-slate-700 mb-1">
                                    在庫数（委員会備品）
                                </label>
                                <div class="flex items-center space-x-1.5">
                                    <input type="number"
                                        id="edit_req_stock_quantity"
                                        name="stock_quantity"
                                        value="{{ old('stock_quantity') }}"
                                        min="0"
                                        max="99999"
                                        placeholder="—"
                                        class="w-full px-3 py-2 text-right font-mono font-bold bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <span id="edit-req-unit-stock" class="text-slate-500 shrink-0">個</span>
                                </div>
                            </div>

                            <div id="edit-req-bring-in-field" class="hidden">
                                <label for="edit_req_bring_in_quantity" class="block font-bold text-slate-700 mb-1">
                                    持込数（個人持込）
                                </label>
                                <div class="flex items-center space-x-1.5">
                                    <input type="number"
                                        id="edit_req_bring_in_quantity"
                                        name="bring_in_quantity"
                                        value="{{ old('bring_in_quantity') }}"
                                        min="0"
                                        max="99999"
                                        placeholder="—"
                                        class="w-full px-3 py-2 text-right font-mono font-bold bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <span id="edit-req-unit-bring-in" class="text-slate-500 shrink-0">個</span>
                                </div>
                            </div>
                        </div>

                        <div id="edit-req-balance-row" class="hidden flex items-center justify-between px-3 py-2 rounded-lg bg-slate-50 border border-slate-200">
                            <span class="font-bold text-slate-600 text-[11px]">過不足プレビュー</span>
                            <span id="edit-req-balance-preview" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border bg-slate-50 text-slate-400 border-slate-200">—</span>
                        </div>

                        <!-- 年次メモ -->
                        <div>
                            <label for="edit_req_notes" class="block font-bold text-slate-700 mb-1">
                                📝 年次メモ（最大255文字）
                            </label>
                            <textarea id="edit_req_notes"
                                name="notes"
                                rows="3"
                                maxlength="255"
                                placeholder="破損状況・買足し予定・持込方法・手配補足など"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 leading-relaxed">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2 shrink-0">
                        <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                        <x-ui.button variant="primary" size="sm" type="submit">💾 保存する</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($sourceEditions->isNotEmpty())
        <!-- モーダル3: 過去回次からコピー -->
        <div id="modal-edition-equipments-clone" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="edition-equipments-clone-title">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
                    <form method="POST" action="{{ route('equipments.requirements.clone-edition') }}">
                        @csrf
                        <input type="hidden" name="festival_edition_id" value="{{ $selectedEdition->id }}">

                        <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                            <h3 id="edition-equipments-clone-title" class="text-sm font-bold text-slate-800">🔁 過去回次から年次数量・在庫をコピー</h3>
                            <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                        </div>

                        <div class="p-5 space-y-3.5 text-xs">
                            <div>
                                <label for="clone_source_edition_id" class="block font-bold text-slate-700 mb-1">
                                    コピー元開催回次 <span class="text-red-500">*</span>
                                </label>
                                <select id="clone_source_edition_id" name="source_edition_id" required
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                                    @foreach($sourceEditions as $src)
                                        <option value="{{ $src->id }}">{{ $src->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="inline-flex items-center space-x-2 cursor-pointer">
                                <input type="checkbox" name="overwrite" value="1" class="rounded border-slate-300 text-indigo-600">
                                <span class="text-slate-700 font-medium">既に登録済みの品目も上書きコピーする</span>
                            </label>
                        </div>

                        <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                            <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                            <x-ui.button variant="primary" size="sm" type="submit">コピーを実行する</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endif
