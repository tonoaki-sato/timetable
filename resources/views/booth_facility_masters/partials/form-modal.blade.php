@php
    $masterEquipmentsPayload = $equipments->map(static fn ($eq): array => [
        'id' => $eq->id,
        'name' => $eq->name,
        'specification' => $eq->specification ?? '',
        'unit' => $eq->unit ?: '個',
        'type_label' => $eq->type_enum->shortLabel(),
    ])->values()->all();
@endphp

<!-- 新規登録・編集兼用 マスターモーダル -->
<div id="modal-master-form" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex justify-center items-start sm:items-center p-3 sm:p-6 min-h-screen" role="dialog" aria-modal="true" aria-labelledby="masterFormModalTitle">
    <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-xl border border-slate-200 my-auto overflow-hidden">
        <!-- 固定ヘッダー -->
        <div class="flex items-center justify-between border-b border-slate-200 p-4 sm:p-5 bg-slate-50/70 shrink-0">
            <h3 id="masterFormModalTitle" class="text-base font-bold text-slate-900 flex items-center space-x-2">
                <span>🗂️</span>
                <span>ブース・設備マスター登録</span>
            </h3>
            <button type="button" id="masterModalCloseBtn" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                <span class="sr-only">閉じる</span>
                <span class="text-lg leading-none">✕</span>
            </button>
        </div>

        <!-- スクロール本文 -->
        <div class="p-4 sm:p-6 overflow-y-auto flex-1 min-h-0">
            <form id="masterEditForm" method="POST" action="{{ route('booth-facility-masters.store') }}"
                data-festival-edition-id="{{ $edition->id }}"
                data-store-url="{{ route('booth-facility-masters.store') }}"
                data-base-update-url="{{ url('booth-facility-masters') }}"
                data-next-codes="{{ json_encode($nextCodeSuggestions) }}"
                data-master-equipments="{{ json_encode($masterEquipmentsPayload, JSON_UNESCAPED_UNICODE) }}"
                class="space-y-3.5 text-xs">
                @csrf
                <input type="hidden" name="_method" id="masterFormMethod" value="POST">
                <input type="hidden" name="festival_edition_id" id="masterFormEditionId" value="{{ $edition->id }}">

                <!-- 1. 区分 ＆ 参加日程 ＆ 設置形態 -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="selectMasterCategory" class="block font-bold text-slate-700 mb-1">
                            区分（ブース / 設備） <span class="text-red-500">*</span>
                        </label>
                        <select id="selectMasterCategory" name="category" required
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                            <optgroup label="出店ブース区分">
                                @foreach($boothCategories as $case)
                                    <option value="{{ $case->value }}" data-group="booth" data-is-goza="{{ $case->isGozaCategory() ? '1' : '0' }}">
                                        {{ $case->icon() }} {{ $case->label() }}
                                    </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="現場設備区分">
                                @foreach($facilityCategories as $case)
                                    <option value="{{ $case->value }}" data-group="facility" data-is-goza="0">
                                        {{ $case->icon() }} {{ $case->label() }}
                                    </option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    <div>
                        <label for="selectParticipationDays" class="block font-bold text-slate-700 mb-1">
                            参加日程 <span class="text-red-500">*</span>
                        </label>
                        <select id="selectParticipationDays" name="participation_days" required
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                            @foreach($participationDays as $pDay)
                                <option value="{{ $pDay->value }}" @selected($pDay === App\Enums\ParticipationDay::Both)>
                                    {{ $pDay->icon() }} {{ $pDay->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="rowBoothTypeSelect">
                        <label for="selectBoothType" class="block font-bold text-slate-700 mb-1">設置形態</label>
                        <select id="selectBoothType" name="booth_type"
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                            <option value="">（指定なし）</option>
                            @foreach($boothTypes as $bType)
                                <option value="{{ $bType->value }}">{{ $bType->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 2. 識別コード ＆ 所属エリア -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="inputMasterCode" class="block font-bold text-slate-700">識別コード <span class="text-red-500">*</span></label>
                            <button type="button" id="btnAutoSuggestCode"
                                class="px-1.5 py-0.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded text-[10px] font-bold transition cursor-pointer"
                                title="選択中のエリア・区分から次の空きコードを自動入力">
                                ✨ 自動採番
                            </button>
                        </div>
                        <input type="text" id="inputMasterCode" name="code" required
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 font-mono uppercase text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500"
                            placeholder="例: A01, B12, W-01, HQ-01">
                    </div>
                    <div>
                        <label for="selectMasterArea" class="block font-bold text-slate-700 mb-1">所属エリア</label>
                        <select id="selectMasterArea" name="area_id"
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                            <option value="">（未設定）</option>
                            @foreach($areas as $area)
                                <option value="{{ $area->id }}" data-inactive="{{ $area->is_active ? '0' : '1' }}">
                                    {{ $area->name }}@if(!$area->is_active)（無効）@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 3. 名称 ＆ 出店者 -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="inputMasterName" class="block font-bold text-slate-700 mb-1">名称・表示名</label>
                        <input type="text" id="inputMasterName" name="name"
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500"
                            placeholder="未入力時は出店者名を表示">
                    </div>
                    <div id="rowVendorSelect">
                        <label for="selectVendor" class="block font-bold text-slate-700 mb-1">出展・出店者</label>
                        <select id="selectVendor" name="vendor_id"
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500">
                            <option value="">（未割当・直接名のみ）</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}">{{ $v->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 4. ござ市コマ割当（ござ市連動・正本参照プレビュー） -->
                <div id="gozaBoothFieldsWrapper" class="p-3 bg-orange-50/60 border border-orange-200 rounded-xl space-y-2.5">
                    <div class="text-[11px] font-bold text-orange-900 flex items-center space-x-1">
                        <span>🎪</span>
                        <span>ござ市 コマ割当（申込正本から自動参照）</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="sm:col-span-2">
                            <label for="selectGozaApplication" class="block font-bold text-slate-700 mb-1">ござ市確定申込との紐づけ</label>
                            <select id="selectGozaApplication" name="goza_application_id"
                                class="w-full bg-white border border-slate-300 rounded-lg py-1.5 px-2 text-slate-800 focus:ring-1 focus:ring-indigo-500">
                                <option value="">（未紐づけ）</option>
                                @foreach($gozaApplications as $app)
                                    <option value="{{ $app->id }}"
                                        data-vendor-id="{{ $app->vendor_id }}"
                                        data-booth-units="{{ $app->total_booth_units }}"
                                        data-fire-label="{{ $app->fire_usage_type_enum->shortLabel() }}"
                                        data-is-own-storefront="{{ $app->is_own_storefront ? '1' : '0' }}"
                                        data-has-in-store-handwash="{{ $app->has_in_store_handwash ? '1' : '0' }}">
                                        {{ $app->application_code }}: {{ $app->vendor?->name ?? '(名称未設定)' }} ({{ number_format((float) $app->total_booth_units, 1) }}コマ)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="inputBoothUnits" class="block font-bold text-slate-700 mb-1">占有コマ数</label>
                            <input type="number" id="inputBoothUnits" name="booth_units" step="0.5" min="0.5" max="10"
                                class="w-full bg-white border border-slate-300 rounded-lg py-1.5 px-2 font-mono text-slate-800 focus:ring-1 focus:ring-indigo-500"
                                placeholder="例: 1.0">
                        </div>
                    </div>
                    <div id="gozaDelegatedPreview" class="hidden flex flex-wrap gap-1.5 pt-1 text-[11px]">
                        <span class="text-slate-500 font-bold">申込側設定:</span>
                        <span id="previewFireBadge" class="px-2 py-0.5 rounded bg-white border border-orange-200 font-bold text-slate-700">—</span>
                        <span id="previewOwnStorefrontBadge" class="hidden px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-bold">🏪 商店街自店前</span>
                        <span id="previewHandwashBadge" class="hidden px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">🚰 店内手洗いあり（20m例外）</span>
                    </div>
                </div>

                <!-- 5. 使用資機材（資機材マスター連動） -->
                <div id="masterEquipmentsSection" class="p-3 bg-sky-50/60 border border-sky-200 rounded-xl space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-sky-950 flex items-center space-x-1">
                            <span>📦</span>
                            <span>使用資機材（資機材マスター選択）</span>
                        </span>
                        <button type="button" id="btnAddMasterEquipmentRow"
                            class="px-2 py-0.5 bg-white hover:bg-sky-100 text-sky-800 border border-sky-300 rounded-md text-[11px] font-bold transition cursor-pointer">
                            ➕ 資機材を追加
                        </button>
                    </div>
                    <div id="masterEquipmentsGozaNotice" class="hidden p-2 bg-orange-50 border border-orange-200 rounded-lg text-[11px] text-orange-900">
                        🎪 ござ市申込に紐づくブースは、申込側の貸出備品が自動集計されます（重複計上を防ぐため個別登録は不要です）。
                    </div>
                    <div id="masterEquipmentsEditor" class="space-y-1.5">
                        <div id="masterEquipmentsRows" class="space-y-1.5"></div>
                        <p id="masterEquipmentsEmptyHint" class="text-[11px] text-slate-500">
                            このブース・設備で使用する資機材がある場合は「資機材を追加」からマスター品目を選択してください。
                        </p>
                    </div>
                </div>

                <!-- 6. 設置場所目安 ＆ 備考 -->
                <div>
                    <label for="inputLocation" class="block font-bold text-slate-700 mb-1">近接店舗・設置場所の目安</label>
                    <input type="text" id="inputLocation" name="location_description"
                        class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500"
                        placeholder="例: 川むら前、長島P水栓横">
                </div>

                <div>
                    <label for="textareaNotes" class="block font-bold text-slate-700 mb-1">内容・取扱品目・特記事項・メモ</label>
                    <textarea id="textareaNotes" name="notes" rows="2"
                        class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500"
                        placeholder="取扱品目、消火器持参、搬入時間要請、設備仕様メモなど"></textarea>
                </div>

                <!-- フッター操作ボタン -->
                <div class="flex items-center justify-end space-x-2 pt-2.5 border-t border-slate-200">
                    <button type="button" id="masterModalCancelBtn" class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-bold transition cursor-pointer">
                        キャンセル
                    </button>
                    <button type="submit" id="masterModalSubmitBtn" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                        💾 保存する
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
