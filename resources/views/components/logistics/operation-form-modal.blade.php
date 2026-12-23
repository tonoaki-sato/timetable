@props([
    'edition',
    'equipments' => collect(),
    'quickGroups' => ['warehouse' => [], 'goza' => [], 'rental' => []],
    'locations' => collect(),
    'sections' => collect(),
    'staffs' => collect(),
    'editionDates' => [],
])

@php
    $equipmentPayloads = $equipments->map(fn ($eq): array => [
        'id' => $eq->id,
        'name' => $eq->name,
        'type' => $eq->type,
        'type_icon' => $eq->type_enum->icon(),
        'quantity' => $eq->quantity,
        'unit' => $eq->unit,
    ])->values()->all();
@endphp

<!-- 搬入出作業（便）登録・編集兼用モーダル -->
<div id="logistics-operation-form-modal"
    class="hidden fixed inset-0 z-50 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-labelledby="logistics-form-modal-title"
    data-store-url="{{ route('logistics.operations.store') }}"
    data-edition-dates='@json($editionDates)'
    data-equipments='@json($equipmentPayloads)'
    data-quick-groups='@json($quickGroups)'>
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-action="close-modal"></div>

    <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
        <div class="relative w-full max-w-3xl bg-white rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden max-h-[calc(100vh-2.5rem)] flex flex-col">

            <!-- ヘッダー -->
            <div class="shrink-0 px-5 py-3.5 bg-slate-50/70 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center space-x-2 min-w-0">
                    <span class="text-lg shrink-0">🚚</span>
                    <div class="min-w-0">
                        <h3 id="logistics-form-modal-title" class="text-sm sm:text-base font-bold text-slate-900 truncate">
                            搬入出作業（便）の登録
                        </h3>
                        <p class="text-[11px] text-slate-500 truncate">
                            いつ・どこからどこへ・誰が動かすかと、まとめて運ぶ機材を設定します。
                        </p>
                    </div>
                </div>
                <button type="button" data-action="close-modal"
                    class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition text-sm cursor-pointer shrink-0"
                    title="閉じる">
                    ✕
                </button>
            </div>

            <form id="logistics-operation-form" method="POST" action="{{ route('logistics.operations.store') }}" class="flex-1 flex flex-col min-h-0">
                @csrf
                <input type="hidden" name="_method" id="op_form_method" value="POST">
                <input type="hidden" name="festival_edition_id" value="{{ $edition->id }}">

                <div class="overflow-y-auto flex-1 p-5 space-y-4 text-xs">
                    <!-- セクション1: いつ・どこへ・誰が -->
                    <div class="space-y-3">
                        <h4 class="font-bold text-slate-800 border-b border-slate-100 pb-1">1. いつ・どこからどこへ・誰が動かすか</h4>

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div>
                                <label for="op_day_phase" class="block text-[11px] font-bold text-slate-700 mb-1">
                                    実施フェーズ <span class="text-red-500">*</span>
                                </label>
                                <select id="op_day_phase" name="day_phase" required
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    @foreach(\App\Enums\LogisticsDayPhase::cases() as $phase)
                                        <option value="{{ $phase->value }}">{{ $phase->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="op_target_date" class="block text-[11px] font-bold text-slate-700 mb-1">実施予定日</label>
                                <input type="date" id="op_target_date" name="target_date" value="{{ $editionDates['pre_day'] ?? '' }}"
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="op_start_time" class="block text-[11px] font-bold text-slate-700 mb-1">開始時刻</label>
                                <input type="time" id="op_start_time" name="start_time"
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="op_end_time" class="block text-[11px] font-bold text-slate-700 mb-1">完了目標</label>
                                <input type="time" id="op_end_time" name="end_time"
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-mono text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label for="op_title" class="block text-[11px] font-bold text-slate-700 mb-1">
                                    作業（便）タイトル <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="op_title" name="title" required maxlength="120"
                                    placeholder="例: 番所地下倉庫 一括倉庫出し"
                                    class="w-full px-3 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="op_operation_type" class="block text-[11px] font-bold text-slate-700 mb-1">
                                    作業種別 <span class="text-red-500">*</span>
                                </label>
                                <select id="op_operation_type" name="operation_type" required
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    @foreach(\App\Enums\LogisticsOperationType::cases() as $opType)
                                        <option value="{{ $opType->value }}">{{ $opType->icon() }} {{ $opType->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- 出発・到着場所 -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-2.5 rounded-xl bg-slate-50/70 border border-slate-200 space-y-1.5">
                                <label for="op_from_location_id" class="block text-[11px] font-bold text-slate-700">
                                    📍 出発場所 (From)
                                </label>
                                <select id="op_from_location_id" name="from_location_id"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-medium text-slate-800">
                                    <option value="">（拠点マスターから選択 または自由入力）</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" data-name="{{ $loc->name }}">{{ $loc->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" id="op_from_location" name="from_location" maxlength="120"
                                    placeholder="または自由入力（例: 業者トラック）"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                            </div>

                            <div class="p-2.5 rounded-xl bg-slate-50/70 border border-slate-200 space-y-1.5">
                                <label for="op_to_location_id" class="block text-[11px] font-bold text-slate-700">
                                    🏁 到着場所 (To)
                                </label>
                                <select id="op_to_location_id" name="to_location_id"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-medium text-slate-800">
                                    <option value="">（拠点マスターから選択 または自由入力）</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" data-name="{{ $loc->name }}">{{ $loc->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" id="op_to_location" name="to_location" maxlength="120"
                                    placeholder="または自由入力（例: ござ市本陣受渡場所）"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                            </div>
                        </div>

                        <!-- 担当班・作業主体・進捗・立会 -->
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div>
                                <label for="op_section_id" class="block text-[11px] font-bold text-slate-700 mb-1">主担当班（任意）</label>
                                @php
                                    $fullDayOpSections = $sections->filter(fn ($l): bool => $l->isFullDay());
                                    $timeSlotOpSections = $sections->filter(fn ($l): bool => $l->isTimeSlot());
                                @endphp
                                <select id="op_section_id" name="section_id"
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-bold text-slate-800">
                                    <option value="">（班指定なし）</option>
                                    @if($fullDayOpSections->isNotEmpty())
                                        <optgroup label="🗓️ 終日担当">
                                            @foreach($fullDayOpSections as $section)
                                                <option value="{{ $section->id }}">{{ $section->icon }} {{ $section->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    @if($timeSlotOpSections->isNotEmpty())
                                        <optgroup label="⏱️ 個別時間帯担当">
                                            @foreach($timeSlotOpSections as $section)
                                                <option value="{{ $section->id }}">{{ $section->icon }} {{ $section->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>

                            <div>
                                <label for="op_operator_type" class="block text-[11px] font-bold text-slate-700 mb-1">
                                    作業主体 <span class="text-red-500">*</span>
                                </label>
                                <select id="op_operator_type" name="operator_type" required
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-bold text-slate-900">
                                    @foreach(\App\Enums\LogisticsOperatorType::cases() as $op)
                                        <option value="{{ $op->value }}">{{ $op->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="op_status" class="block text-[11px] font-bold text-slate-700 mb-1">
                                    進捗 <span class="text-red-500">*</span>
                                </label>
                                <select id="op_status" name="status" required
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-bold text-slate-900">
                                    @foreach(\App\Enums\LogisticsOperationStatus::cases() as $st)
                                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="op_witness_staff_id" class="block text-[11px] font-bold text-slate-700 mb-1">立会・責任者</label>
                                <select id="op_witness_staff_id" name="witness_staff_id"
                                    class="w-full px-2.5 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs font-medium text-slate-800">
                                    <option value="">（指定なし）</option>
                                    @foreach($staffs as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="inline-flex items-center space-x-2 cursor-pointer select-none">
                                <input type="checkbox" id="op_witness_required" name="witness_required" value="1"
                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                                <span class="font-bold text-slate-700 text-xs">👁️ スタッフ立会必須</span>
                            </label>
                        </div>

                        <div>
                            <label for="op_notes" class="block text-[11px] font-bold text-slate-700 mb-1">注意事項・申し送りメモ</label>
                            <textarea id="op_notes" name="notes" rows="2" maxlength="2000"
                                placeholder="例: 台車2台使用。駐車場は12:00貸切開始後に進入すること。"
                                class="w-full px-3 py-2 bg-slate-50/60 border border-slate-300 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                        </div>
                    </div>

                    <!-- セクション2: 対象機材・荷物チェックリスト -->
                    <div class="space-y-2.5 pt-3 border-t border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="font-bold text-slate-800">2. 対象機材・荷物（任意・複数選択可）</h4>
                            <span class="text-[11px] text-slate-500">明細を登録せず便の大枠予定だけでも保存できます</span>
                        </div>

                        <!-- クイック追加チップ & 個別追加コントロール -->
                        <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] font-bold text-slate-600 mr-1">クイック追加:</span>
                                <button type="button" data-quick-add="warehouse"
                                    class="px-2 py-1 bg-white hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-300 rounded-lg text-[11px] font-bold transition cursor-pointer">
                                    + 倉庫保管の自前資材
                                </button>
                                <button type="button" data-quick-add="goza"
                                    class="px-2 py-1 bg-white hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-300 rounded-lg text-[11px] font-bold transition cursor-pointer">
                                    + ござ市貸出資材
                                </button>
                                <button type="button" data-quick-add="rental"
                                    class="px-2 py-1 bg-white hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-300 rounded-lg text-[11px] font-bold transition cursor-pointer">
                                    + レンタル資材
                                </button>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-2">
                                <div class="flex-1 flex items-center gap-1.5">
                                    <select id="op_equipment_picker"
                                        aria-label="資材マスターから追加"
                                        class="flex-1 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-medium text-slate-800">
                                        <option value="">資材マスターから選択して追加...</option>
                                        @foreach($equipments as $eq)
                                            <option value="{{ $eq->id }}">
                                                {{ $eq->type_enum->icon() }} {{ $eq->name }}（{{ $eq->unit }}）
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button" data-action="add-picked-equipment"
                                        class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition shrink-0 cursor-pointer">
                                        追加
                                    </button>
                                </div>
                                <button type="button" data-action="add-freetext-item"
                                    class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-xs font-bold transition shrink-0 cursor-pointer">
                                    + マスター外の荷物を追加
                                </button>
                            </div>
                        </div>

                        <!-- 明細テーブル -->
                        <div class="overflow-x-auto border border-slate-200 rounded-xl bg-white">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                                    <tr>
                                        <th class="py-2 px-2.5">品目名 <span class="text-red-500">*</span></th>
                                        <th class="py-2 px-2.5 w-20">数量</th>
                                        <th class="py-2 px-2.5 w-20">単位</th>
                                        <th class="py-2 px-2.5">補足メモ</th>
                                        <th class="py-2 px-2.5 w-12 text-center">削除</th>
                                    </tr>
                                </thead>
                                <tbody id="op-items-tbody" class="divide-y divide-slate-100"></tbody>
                            </table>
                            <div id="op-items-empty" class="p-4 text-center text-slate-400 text-[11px]">
                                対象機材・荷物はまだ追加されていません。上のボタンから追加するか、明細なしでそのまま保存できます。
                            </div>
                        </div>
                    </div>
                </div>

                <!-- フッター -->
                <div class="shrink-0 px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end space-x-2">
                    <x-ui.button variant="secondary" size="sm" type="button" data-action="close-modal">
                        キャンセル
                    </x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit" id="op-form-submit-btn">
                        作業を保存する
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
