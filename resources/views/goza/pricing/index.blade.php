<x-layouts.app title="料金・貸出単価設定（随時改定）">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-5">

    <!-- 1. ナビゲーション & ヘッダー -->
    <x-page-header
        title="料金・貸出単価設定（随時改定）"
        icon="💴"
        description="時世に応じて改定可能な現行の出店料・貸出備品単価（2日分込み）・追加ゴミ袋単価を管理します。過去の確定申込は申込時単価がスナップショット保護されます。">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">🎪 ござ市</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">💴 料金・貸出単価設定</span>
        </x-slot:breadcrumbs>

        <x-slot:actions>
            @can('manage', App\Models\GozaRentalItem::class)
                <x-ui.button variant="header-action" id="btn-open-create-rental-item" data-store-url="{{ route('goza.pricing.rentals.store') }}">
                    <span>➕</span>
                    <span>貸出品を追加</span>
                </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @php
        $vendorMasterTabs = [
            ['key' => 'vendors', 'label' => '出展・出店者マスター', 'icon' => '🏪', 'url' => route('vendors.index')],
        ];
        if (auth()->user()?->can('viewAny', App\Models\GozaFeeMaster::class)) {
            $vendorMasterTabs[] = ['key' => 'goza-pricing', 'label' => '料金・貸出単価設定', 'icon' => '💴', 'url' => route('goza.pricing.index')];
        }
    @endphp
    <x-section-tabs label="出店者・料金設定セクション" active="goza-pricing" :tabs="$vendorMasterTabs" />

    <x-ui.validation-errors title="料金・貸出品の入力内容にエラーがあります。" />

    <!-- 2. 出店料マスター -->
    <section class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-800">🏪 現行 出店料マスター（2日間込み単価）</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">加盟店は1区画目が「加盟店1区画目単価」、2区画目以降が各区分の半額相当で自動計算されます（1日のみ出店でも2日分込み同額）。</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50/70 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">区分 / 表示名称</th>
                        <th class="px-4 py-2.5 text-right">加盟店 1区画目</th>
                        <th class="px-4 py-2.5 text-right">加盟店 2区画目以降</th>
                        <th class="px-4 py-2.5 text-right">一般単価</th>
                        <th class="px-4 py-2.5">最終改定日 / メモ</th>
                        <th class="px-4 py-2.5 text-right">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($feeMasters as $fee)
                        @php
                            $feePayload = json_encode(\App\Presenters\GozaPricingPresenter::feeMasterPayload($fee), JSON_UNESCAPED_UNICODE);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $fee->display_label }}</div>
                                @if($fee->booth_category_enum)
                                    <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded text-[10px] font-bold border {{ $fee->booth_category_enum->badgeClasses() }}">
                                        {{ $fee->booth_category_enum->label() }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-indigo-700">{{ number_format($fee->member_first_unit_fee) }} 円</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-indigo-700">{{ number_format($fee->member_extra_unit_fee) }} 円</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ number_format($fee->general_unit_fee) }} 円</td>
                            <td class="px-4 py-3 text-slate-600">
                                <div class="font-mono text-[11px]">{{ $fee->revised_at?->format('Y-m-d') ?? '—' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $fee->revision_note ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @can('manage', $fee)
                                    <button type="button"
                                        class="btn-edit-fee-master inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                        data-fee="{{ $feePayload }}">
                                        <span>✏️</span>
                                        <span>改定</span>
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <!-- 3. ござ市 貸出品単価マスター -->
    <section class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800">🏕️ 現行 ござ市貸出品単価マスター（2日間込み）</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">ウエイト等の貸出単位は「個」や「組」を柔軟に設定可能です（在庫換算係数により保有在庫実数を算出）。</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50/70 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">貸出品名</th>
                        <th class="px-4 py-2.5">紐づく資機材 / 調達区分</th>
                        <th class="px-4 py-2.5 text-right">単価（2日分込み）</th>
                        <th class="px-4 py-2.5">貸出単位 / 在庫換算</th>
                        <th class="px-4 py-2.5">状態 / 最終改定</th>
                        <th class="px-4 py-2.5 text-right">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rentalItems as $rentalItem)
                        @php
                            $rentalPayload = json_encode(\App\Presenters\GozaPricingPresenter::rentalItemPayload($rentalItem), JSON_UNESCAPED_UNICODE);
                            $eq = $rentalItem->equipment;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $rentalItem->name }}</div>
                                @if($rentalItem->bundledRentalItem)
                                    <div class="inline-flex items-center mt-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                        🎁 セット付属: {{ $rentalItem->bundledRentalItem->name }}（現地調理で自動連動・同数まで0円）
                                    </div>
                                @endif
                                @if($rentalItem->description)
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $rentalItem->description }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ $eq?->name ?? '—' }}</div>
                                <div class="flex items-center space-x-1.5 mt-1">
                                    @if($eq)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $eq->type_enum->badgeClasses() }}">
                                            {{ $eq->type_enum->icon() }} {{ $eq->type_enum->shortLabel() }}
                                        </span>
                                        @if($eq->isRental())
                                            <span class="text-[10px] text-sky-700">確定後発注</span>
                                        @else
                                            <span class="text-[10px] font-mono text-slate-600">単位: {{ $eq->unit }}</span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ number_format($rentalItem->unit_price) }} 円 / {{ $rentalItem->unit_label }}
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-700 whitespace-nowrap">
                                1{{ $rentalItem->unit_label }} = 実数 {{ $rentalItem->unit_pack_size }}{{ $eq?->unit ?? '個' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($rentalItem->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">受付中</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">停止中</span>
                                @endif
                                <div class="text-[10px] text-slate-500 font-mono mt-1">{{ $rentalItem->revised_at?->format('Y-m-d') ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center space-x-1.5">
                                    @can('manage', $rentalItem)
                                        <button type="button"
                                            class="btn-edit-rental-item inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                            data-rental="{{ $rentalPayload }}">
                                            <span>✏️</span>
                                            <span>編集</span>
                                        </button>
                                        <form method="POST" action="{{ route('goza.pricing.rentals.destroy', $rentalItem) }}" class="inline"
                                            data-confirm="貸出品「{{ $rentalItem->name }}」を削除しますか？&#10;※ 申込明細で使用中の場合は削除できず、受付停止へ切り替える必要があります。">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button variant="delete" size="xs" type="submit">
                                                <span>🗑️</span>
                                                <span>削除</span>
                                            </x-ui.button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-400">貸出品が登録されていません。</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- 4. その他随時改定単価設定（追加ゴミ袋等） -->
    <section class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-800">🛍️ 追加ゴミ袋等 随時改定単価設定</h2>
            <p class="text-[11px] text-slate-500 mt-0.5">当日受付（9:00〜）の追加ゴミ袋販売時に本単価がスナップショット適用されます。</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50/70 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">項目名</th>
                        <th class="px-4 py-2.5 text-right">単価</th>
                        <th class="px-4 py-2.5">最終改定日 / メモ</th>
                        <th class="px-4 py-2.5 text-right">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($pricingSettings as $setting)
                        @php
                            $settingPayload = json_encode(\App\Presenters\GozaPricingPresenter::settingPayload($setting), JSON_UNESCAPED_UNICODE);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $setting->label }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ number_format($setting->amount) }} 円</td>
                            <td class="px-4 py-3 text-slate-600">
                                <span class="font-mono text-[11px]">{{ $setting->revised_at?->format('Y-m-d') ?? '—' }}</span>
                                <span class="ml-2 text-[11px] text-slate-500">{{ $setting->revision_note ?: '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('manage', $setting)
                                    <button type="button"
                                        class="btn-edit-pricing-setting inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                        data-setting="{{ $settingPayload }}">
                                        <span>✏️</span>
                                        <span>改定</span>
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

</div>

@can('manage', App\Models\GozaFeeMaster::class)
<!-- モーダル1: 出店料マスター改定 -->
<div id="modal-fee-master-form" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="fee-modal-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full sm:max-w-lg rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <form id="form-fee-master-mutation" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                    <h3 id="fee-modal-title" class="text-sm font-bold text-slate-800">🏪 出店料マスターの改定</h3>
                    <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>
                <div class="p-5 space-y-3.5 text-xs">
                    <div>
                        <label for="fee_display_label" class="block font-bold text-slate-700 mb-1">表示名称 <span class="text-red-500">*</span></label>
                        <input type="text" id="fee_display_label" name="display_label" required maxlength="100"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="fee_member_first" class="block font-bold text-slate-700 mb-1">加盟店1区画目 <span class="text-red-500">*</span></label>
                            <input type="number" id="fee_member_first" name="member_first_unit_fee" required min="0"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                        <div>
                            <label for="fee_member_extra" class="block font-bold text-slate-700 mb-1">加盟店2区画目以降 <span class="text-red-500">*</span></label>
                            <input type="number" id="fee_member_extra" name="member_extra_unit_fee" required min="0"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                        <div>
                            <label for="fee_general" class="block font-bold text-slate-700 mb-1">一般単価 <span class="text-red-500">*</span></label>
                            <input type="number" id="fee_general" name="general_unit_fee" required min="0"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="fee_revised_at" class="block font-bold text-slate-700 mb-1">改定日</label>
                            <input type="date" id="fee_revised_at" name="revised_at"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                        <div class="col-span-2">
                            <label for="fee_revision_note" class="block font-bold text-slate-700 mb-1">時世改定メモ</label>
                            <input type="text" id="fee_revision_note" name="revision_note" maxlength="255"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                        </div>
                    </div>
                </div>
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                    <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit">改定を保存する</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- モーダル2: 貸出品マスター登録・編集 -->
<div id="modal-rental-item-form" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="rental-modal-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full sm:max-w-xl rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <form id="form-rental-item-mutation" method="POST" action="{{ route('goza.pricing.rentals.store') }}">
                @csrf
                <input type="hidden" id="rental-form-method" name="_method" value="POST">
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                    <h3 id="rental-modal-title" class="text-sm font-bold text-slate-800">🏕️ ござ市貸出品の登録</h3>
                    <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>
                <div class="p-5 space-y-3.5 text-xs">
                    <div>
                        <label for="rental_equipment_id" class="block font-bold text-slate-700 mb-1">紐づく資機材マスター <span class="text-red-500">*</span></label>
                        <select id="rental_equipment_id" name="equipment_id" required
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            <option value="">資機材を選択してください</option>
                            @foreach($eligibleEquipments as $eq)
                                <option value="{{ $eq->id }}">
                                    {{ $eq->type_enum->shortLabel() }} | {{ $eq->name }}@if($eq->specification)（{{ $eq->specification }}）@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="rental_item_role" class="block font-bold text-slate-700 mb-1">ござ市品目役割 <span class="text-red-500">*</span></label>
                        <select id="rental_item_role" name="item_role" required
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            @foreach(\App\Enums\Goza\GozaRentalItemRole::cases() as $roleCase)
                                <option value="{{ $roleCase->value }}">{{ $roleCase->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="rental_bundled_rental_item_id" class="block font-bold text-slate-700 mb-1">基本セット付属貸出品（任意・現地調理で同数まで0円連動）</label>
                        <select id="rental_bundled_rental_item_id" name="bundled_rental_item_id"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                            <option value="">（なし・単独貸出品）</option>
                            @foreach($rentalItems as $candidateItem)
                                <option value="{{ $candidateItem->id }}">
                                    {{ $candidateItem->name }}（{{ number_format($candidateItem->unit_price) }}円/{{ $candidateItem->unit_label }}）
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="rental_name" class="block font-bold text-slate-700 mb-1">貸出品表示名 <span class="text-red-500">*</span></label>
                            <input type="text" id="rental_name" name="name" required maxlength="100"
                                placeholder="例: ウエイト / ウエイト（4個セット）"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                        </div>
                        <div>
                            <label for="rental_unit_price" class="block font-bold text-slate-700 mb-1">貸出単価（2日分込み・円） <span class="text-red-500">*</span></label>
                            <input type="number" id="rental_unit_price" name="unit_price" required min="0"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="rental_unit_label" class="block font-bold text-slate-700 mb-1">貸出表示単位 <span class="text-red-500">*</span></label>
                            <input type="text" id="rental_unit_label" name="unit_label" value="個" required maxlength="20"
                                placeholder="個 / 張 / 枚 / 組"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                        </div>
                        <div>
                            <label for="rental_unit_pack_size" class="block font-bold text-slate-700 mb-1">在庫換算係数 <span class="text-red-500">*</span></label>
                            <input type="number" id="rental_unit_pack_size" name="unit_pack_size" value="1" required min="1" max="100"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                        <div>
                            <label for="rental_display_order" class="block font-bold text-slate-700 mb-1">表示順</label>
                            <input type="number" id="rental_display_order" name="display_order" min="0"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                    </div>
                    <div>
                        <label for="rental_description" class="block font-bold text-slate-700 mb-1">単位・運用ガイドメモ</label>
                        <input type="text" id="rental_description" name="description" maxlength="500"
                            placeholder="例: 4個1組固定ではないため1個単位で必要数を入力"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                    </div>
                    <div class="grid grid-cols-3 gap-3 items-center">
                        <div>
                            <label for="rental_revised_at" class="block font-bold text-slate-700 mb-1">改定日</label>
                            <input type="date" id="rental_revised_at" name="revised_at"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                        <div class="col-span-2">
                            <label for="rental_revision_note" class="block font-bold text-slate-700 mb-1">時世改定メモ</label>
                            <input type="text" id="rental_revision_note" name="revision_note" maxlength="255"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                        </div>
                    </div>
                    <div>
                        <label class="inline-flex items-center space-x-2 cursor-pointer">
                            <input type="checkbox" id="rental_is_active" name="is_active" value="1" checked class="rounded border-slate-300 text-indigo-600">
                            <span class="font-bold text-slate-700">現行申込の貸出対象として受け付ける（有効）</span>
                        </label>
                    </div>
                </div>
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                    <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit" id="rental-form-submit-btn">貸出品を保存する</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- モーダル3: その他単価設定改定 -->
<div id="modal-pricing-setting-form" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="setting-modal-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full sm:max-w-md rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <form id="form-pricing-setting-mutation" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                    <h3 id="setting-modal-title" class="text-sm font-bold text-slate-800">🛍️ 単価設定の改定</h3>
                    <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>
                <div class="p-5 space-y-3.5 text-xs">
                    <div>
                        <label for="setting_label" class="block font-bold text-slate-700 mb-1">設定名称 <span class="text-red-500">*</span></label>
                        <input type="text" id="setting_label" name="label" required maxlength="100"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                    </div>
                    <div>
                        <label for="setting_amount" class="block font-bold text-slate-700 mb-1">単価（円） <span class="text-red-500">*</span></label>
                        <input type="number" id="setting_amount" name="amount" required min="0"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="setting_revised_at" class="block font-bold text-slate-700 mb-1">改定日</label>
                            <input type="date" id="setting_revised_at" name="revised_at"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900">
                        </div>
                        <div>
                            <label for="setting_revision_note" class="block font-bold text-slate-700 mb-1">時世改定メモ</label>
                            <input type="text" id="setting_revision_note" name="revision_note" maxlength="255"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900">
                        </div>
                    </div>
                </div>
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                    <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit">設定を保存する</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@vite(['resources/js/goza-pricing.js'])
</x-layouts.app>
