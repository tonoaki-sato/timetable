<!-- モーダル1: 明細詳細（閲覧専用） -->
<div id="modal-rental-line-detail" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="rental-line-detail-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                <h3 id="rental-line-detail-title" class="text-sm font-bold text-slate-800">⛺ レンタル資機材明細 詳細</h3>
                <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">✕</button>
            </div>
            <div class="p-4 sm:p-5 space-y-3.5 text-xs flex-1 min-h-0 overflow-y-auto">
                <div class="grid grid-cols-2 gap-3 bg-slate-50 border border-slate-200/80 rounded-xl p-3.5">
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[11px]">品目名 / 規格</span>
                        <span id="detail-rental-name" class="font-bold text-slate-900 text-sm block mt-0.5">—</span>
                        <span id="detail-rental-spec" class="font-mono text-slate-500 text-[11px] block"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">手配数量</span>
                        <span id="detail-rental-qty" class="font-mono font-bold text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">年次必要数（過不足）</span>
                        <span id="detail-rental-required" class="font-mono font-bold text-slate-700 block mt-0.5">—</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[11px]">適用単価 / 税抜小計</span>
                        <span id="detail-rental-price" class="font-mono font-bold text-indigo-800 block mt-0.5">—</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[11px]">備考</span>
                        <span id="detail-rental-notes" class="text-slate-700 block mt-0.5">—</span>
                    </div>
                </div>

                <div class="border border-sky-200 bg-sky-50/50 rounded-xl p-3.5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-sky-900 font-bold text-[11px]">📈 マスター参考単価の改定履歴</span>
                        <span id="detail-rental-master-price" class="font-mono font-bold text-sky-800 text-[11px]"></span>
                    </div>
                    <div id="detail-rental-histories" class="space-y-1 max-h-36 overflow-y-auto text-[11px]"></div>
                </div>
            </div>
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end shrink-0">
                <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">閉じる</x-ui.button>
            </div>
        </div>
    </div>
</div>

@can('update', \App\Models\RentalOrder::class)
    <!-- モーダル2: 基本設定・消費税率 -->
    <div id="modal-rental-order-meta" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="rental-order-meta-title">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden">
                <form method="POST" action="{{ route('equipments.rentals.order.update') }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">

                    <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                        <h3 id="rental-order-meta-title" class="text-sm font-bold text-slate-800">⚙️ レンタル手配 基本設定・消費税率</h3>
                        <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">✕</button>
                    </div>

                    <div class="p-4 sm:p-5 space-y-3.5 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label for="rental_vendor_name" class="block font-bold text-slate-700 mb-1">手配先レンタル会社名 <span class="text-red-500">*</span></label>
                                <input type="text" id="rental_vendor_name" name="vendor_name" required maxlength="120"
                                    value="{{ old('vendor_name', ($order?->vendor_name ?? '') !== '' ? $order->vendor_name : config('festival.default_rental_vendor')) }}"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            </div>
                            <div>
                                <label for="rental_tax_rate" class="block font-bold text-slate-700 mb-1">適用消費税率（%） <span class="text-red-500">*</span></label>
                                <input type="number" id="rental_tax_rate" name="tax_rate" required min="0" max="50" step="0.1"
                                    value="{{ old('tax_rate', number_format($order?->tax_rate ?? 10.0, 1, '.', '')) }}"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono font-bold text-slate-900">
                            </div>
                        </div>
                        <div>
                            <label for="rental_order_notes" class="block font-bold text-slate-700 mb-1">見積番号・条件・全体メモ</label>
                            <textarea id="rental_order_notes" name="notes" rows="3" maxlength="2000"
                                placeholder="例: 見積番号 Q-2026-101 / 搬入日時 / 雨天時増減条件など"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">{{ old('notes', $order?->notes) }}</textarea>
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                        <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                        <x-ui.button variant="primary" size="sm" type="submit">保存する</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- モーダル3: 資機材行 追加 -->
    <div id="modal-rental-add-equipment" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="rental-add-equipment-title">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden">
                <form method="POST" action="{{ route('equipments.rentals.lines.store') }}">
                    @csrf
                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">
                    <input type="hidden" name="line_type" value="equipment">

                    <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                        <h3 id="rental-add-equipment-title" class="text-sm font-bold text-slate-800">⛺ レンタル資機材明細の追加</h3>
                        <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">✕</button>
                    </div>

                    <div class="p-4 sm:p-5 space-y-3.5 text-xs">
                        <div>
                            <label for="add_equip_master_id" class="block font-bold text-slate-700 mb-1">資機材マスターから選択（任意）</label>
                            <select id="add_equip_master_id" name="equipment_id"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                                <option value="">（自由入力／スポット品目として追加）</option>
                                @foreach($availableEquipments as $eq)
                                    <option value="{{ $eq->id }}"
                                        data-name="{{ $eq->name }}"
                                        data-unit="{{ $eq->unit }}"
                                        data-price="{{ $eq->latestRentalPrice?->unit_price ?? '' }}">
                                        {{ $eq->name }}@if($eq->specification)（{{ $eq->specification }}）@endif
                                        @if($eq->latestRentalPrice) — ¥{{ number_format($eq->latestRentalPrice->unit_price) }}/{{ $eq->unit }} @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label for="add_equip_name" class="block font-bold text-slate-700 mb-1">品目名 <span class="text-red-500">*</span></label>
                                <input type="text" id="add_equip_name" name="name" required maxlength="255"
                                    placeholder="例: ステージ用スポットライト"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            </div>
                            <div>
                                <label for="add_equip_unit" class="block font-bold text-slate-700 mb-1">単位</label>
                                <input type="text" id="add_equip_unit" name="unit" value="個" maxlength="20"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="add_equip_qty" class="block font-bold text-slate-700 mb-1">数量 <span class="text-red-500">*</span></label>
                                <input type="number" id="add_equip_qty" name="quantity" value="1" required min="0" max="100000"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                            </div>
                            <div>
                                <label for="add_equip_price" class="block font-bold text-slate-700 mb-1">単価(税抜・円)</label>
                                <input type="number" id="add_equip_price" name="unit_price" value="0" min="0" max="99999999"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                            </div>
                        </div>
                        <div>
                            <label for="add_equip_notes" class="block font-bold text-slate-700 mb-1">備考</label>
                            <input type="text" id="add_equip_notes" name="notes" maxlength="255"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                        <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                        <x-ui.button variant="primary" size="sm" type="submit">追加する</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- モーダル3b: 資機材行 編集 -->
    <div id="modal-rental-edit-equipment" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="rental-edit-equipment-title">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden">
                <form id="form-rental-edit-equipment" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="line_type" value="equipment">

                    <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                        <h3 id="rental-edit-equipment-title" class="text-sm font-bold text-slate-800">✏️ レンタル資機材明細の編集</h3>
                        <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">✕</button>
                    </div>

                    <div class="p-4 sm:p-5 space-y-3.5 text-xs">
                        <div id="edit_equip_master_info" class="hidden bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-[11px] text-slate-600"></div>
                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label for="edit_equip_name" class="block font-bold text-slate-700 mb-1">品目名 <span class="text-red-500">*</span></label>
                                <input type="text" id="edit_equip_name" name="name" required maxlength="255"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            </div>
                            <div>
                                <label for="edit_equip_unit" class="block font-bold text-slate-700 mb-1">単位 <span class="text-red-500">*</span></label>
                                <input type="text" id="edit_equip_unit" name="unit" required maxlength="20"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="edit_equip_qty" class="block font-bold text-slate-700 mb-1">数量 <span class="text-red-500">*</span></label>
                                <input type="number" id="edit_equip_qty" name="quantity" required min="0" max="100000"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                            </div>
                            <div>
                                <label for="edit_equip_price" class="block font-bold text-slate-700 mb-1">適用単価(税抜・円) <span class="text-red-500">*</span></label>
                                <input type="number" id="edit_equip_price" name="unit_price" required min="0" max="99999999"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                            </div>
                        </div>
                        <div>
                            <label for="edit_equip_notes" class="block font-bold text-slate-700 mb-1">備考</label>
                            <input type="text" id="edit_equip_notes" name="notes" maxlength="255"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                        <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                        <x-ui.button variant="primary" size="sm" type="submit">更新する</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- モーダル4: 労務費等・営業経費・値引き 追加／編集兼用 -->
    <div id="modal-rental-expense-form" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="rental-expense-modal-title">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden">
                <form id="form-rental-expense-mutation" method="POST" action="{{ route('equipments.rentals.lines.store') }}"
                    data-store-url="{{ route('equipments.rentals.lines.store') }}"
                    data-equipment-subtotal="{{ $totals->equipmentSubtotal }}"
                    data-labor-expense-subtotal="{{ $totals->laborExpenseSubtotal }}">
                    @csrf
                    <input type="hidden" id="expense-form-method" name="_method" value="POST">
                    <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">

                    <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                        <h3 id="rental-expense-modal-title" class="text-sm font-bold text-slate-800">🚚 労務費等・営業経費・値引きの追加</h3>
                        <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">✕</button>
                    </div>

                    <div class="p-4 sm:p-5 space-y-3.5 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="expense_line_type" class="block font-bold text-slate-700 mb-1">種別 <span class="text-red-500">*</span></label>
                                <select id="expense_line_type" name="line_type" required
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800">
                                    <option value="expense">🚚 労務費等</option>
                                    <option value="overhead">📊 定率経費（営業経費等）</option>
                                    <option value="discount">🏷️ 値引き・調整</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="expense_name" class="block font-bold text-slate-700 mb-1">項目名 <span class="text-red-500">*</span></label>
                                <input type="text" id="expense_name" name="name" required maxlength="255"
                                    placeholder="例: 運搬搬入出費、設営撤去作業費、営業経費、特別値引き"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            </div>
                        </div>

                        <div id="expense-fixed-fields" class="space-y-2.5">
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label for="expense_quantity" class="block font-bold text-slate-700 mb-1">数量 <span class="text-red-500">*</span></label>
                                    <input type="number" id="expense_quantity" name="quantity" value="1" required min="1" max="100000"
                                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                                </div>
                                <div>
                                    <label for="expense_unit" class="block font-bold text-slate-700 mb-1">単位 <span class="text-red-500">*</span></label>
                                    <input type="text" id="expense_unit" name="unit" value="式" required maxlength="20"
                                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                                </div>
                                <div>
                                    <label for="expense_unit_price" class="block font-bold text-slate-700 mb-1">金額/単価(税抜) <span class="text-red-500">*</span></label>
                                    <input type="number" id="expense_unit_price" name="unit_price" value="0" required min="0" max="99999999"
                                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                                </div>
                            </div>
                            <p id="expense-discount-hint" class="hidden text-[11px] text-rose-700">※ 「値引き・調整」を選択した場合は正の金額を入力しても自動でマイナス計上されます（営業経費の算定対象外）。</p>
                        </div>

                        <div id="expense-overhead-fields" class="hidden space-y-2.5">
                            <div class="grid grid-cols-3 gap-3 items-end">
                                <div>
                                    <label for="expense_rate" class="block font-bold text-slate-700 mb-1">料率（%） <span class="text-red-500">*</span></label>
                                    <div class="flex items-center space-x-1.5">
                                        <input type="number" id="expense_rate" name="rate" value="10" min="0" max="100" step="0.01" disabled
                                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono font-bold text-right text-slate-900">
                                        <span class="font-bold text-slate-600">%</span>
                                    </div>
                                </div>
                                <div class="col-span-2">
                                    <div id="expense-overhead-preview" class="bg-violet-50 border border-violet-200 rounded-lg p-2.5 text-[11px] font-mono text-violet-900"></div>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-500">※ 資機材費 計と労務費等 計の合算額に料率を掛けて自動算出します（1円未満切り捨て・値引きは対象外）。資機材や労務費等を変更すると金額も自動連動します。</p>
                        </div>

                        <div>
                            <label for="expense_notes" class="block font-bold text-slate-700 mb-1">積算根拠・備考</label>
                            <input type="text" id="expense_notes" name="notes" maxlength="255"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                        <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                        <x-ui.button variant="primary" size="sm" type="submit" id="expense-form-submit-btn">保存する</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- モーダル5: 過去回次からコピー -->
    @if($sourceEditions->isNotEmpty())
        <div id="modal-rental-clone" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="rental-clone-modal-title">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden">
                    <form method="POST" action="{{ route('equipments.rentals.clone-edition') }}">
                        @csrf
                        <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">

                        <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                            <h3 id="rental-clone-modal-title" class="text-sm font-bold text-slate-800">🔁 過去回次からレンタル構成をコピー</h3>
                            <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">✕</button>
                        </div>

                        <div class="p-4 sm:p-5 space-y-3.5 text-xs">
                            <div>
                                <label for="clone_source_edition_id" class="block font-bold text-slate-700 mb-1">コピー元の開催回次 <span class="text-red-500">*</span></label>
                                <select id="clone_source_edition_id" name="source_edition_id" required
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                                    @foreach($sourceEditions as $src)
                                        <option value="{{ $src->id }}">{{ $src->name }}（{{ $src->year }}年）</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="clone_price_mode" class="block font-bold text-slate-700 mb-1">単価の引き継ぎ方法 <span class="text-red-500">*</span></label>
                                <select id="clone_price_mode" name="price_mode" required
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                                    <option value="current_master">最新のマスター参考単価を適用（未設定品目は過去単価）</option>
                                    <option value="keep_source">コピー元回次の単価をそのまま維持</option>
                                </select>
                            </div>
                            <div class="space-y-2">
                                <label class="inline-flex items-center space-x-2 cursor-pointer">
                                    <input type="hidden" name="include_expenses" value="0">
                                    <input type="checkbox" name="include_expenses" value="1" checked class="rounded border-slate-300 text-indigo-600">
                                    <span class="font-bold text-slate-700">労務費等・営業経費・値引き行も一緒にコピーする</span>
                                </label>
                                <label class="flex items-center space-x-2 cursor-pointer">
                                    <input type="checkbox" name="overwrite" value="1" class="rounded border-slate-300 text-rose-600">
                                    <span class="font-bold text-rose-700">対象回次の既存明細を上書きして置き換える</span>
                                </label>
                            </div>
                            <p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                                ※ コピー元の数量・構成を引き継ぎます。コピー後に「年次必要数から数量を取込」で最新の必要数量を反映することもできます。
                            </p>
                        </div>

                        <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                            <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                            <x-ui.button variant="primary" size="sm" type="submit">コピーを実行する</x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endcan
