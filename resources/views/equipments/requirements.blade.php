<x-layouts.app title="年次 資機材必要数・在庫管理">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            title="年次 資機材必要数・在庫管理"
            icon="🧮"
            description="開催回次ごとの必要数量・在庫数（委員会備品）・持込数（個人持込）と自動算定結果を管理します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">⏱️ 運行・人員・資機材</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🧮 年次 資機材必要数・在庫管理</span>
            </x-slot:breadcrumbs>

            @if($selectedEdition)
                <x-slot:badges>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 whitespace-nowrap">
                        🗓️ {{ $selectedEdition->name }}
                    </span>
                    @if($summary->shortageItemCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-800 border border-rose-200 whitespace-nowrap">
                            ⚠️ 不足 {{ $summary->shortageItemCount }}品目
                        </span>
                    @endif
                </x-slot:badges>
            @endif

            <x-slot:actions>
                @if($selectedEdition)
                    @can('update', App\Models\Equipment::class)
                        @if($sourceEditions->isNotEmpty())
                            <x-ui.button variant="header-action" id="btn-open-edition-equipment-clone">
                                <span>🔁</span>
                                <span>過去回次からコピー</span>
                            </x-ui.button>
                        @endif
                    @endcan
                    <x-ui.button variant="header-action" :href="route('equipments.requirements.export-csv', ['festival_edition_id' => $selectedEdition->id])">
                        <span>📄</span>
                        <span>必要数CSV</span>
                    </x-ui.button>
                    <x-ui.button variant="header-action" :href="route('equipments.requirements.pdf', ['festival_edition_id' => $selectedEdition->id])" target="_blank">
                        <span>🖨️</span>
                        <span>必要数PDF</span>
                    </x-ui.button>
                @endif
            </x-slot:actions>
        </x-page-header>

        <x-section-tabs label="資機材手配・レンタルセクション" active="requirements" :tabs="\App\Presenters\NavigationPresenter::equipmentOpsTabs($selectedEdition?->id)" />

        <x-ui.validation-errors title="入力内容に不備があります。" />

        @if(! $selectedEdition)
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-slate-500 space-y-2 text-xs">
                <span class="text-3xl block">🗓️</span>
                <p class="font-bold text-slate-700">開催回次がまだ登録されていません</p>
                <p>開催回次管理画面から対象年度・開催回次を登録してください。</p>
            </div>
        @else
            @php
                $canEdit = auth()->user()?->can('update', App\Models\Equipment::class) ?? false;
                $hasAnyItems = count($committeeItems) > 0 || count($rentalItems) > 0 || count($personalItems) > 0;
                $rowIndex = 0;
            @endphp

            <!-- 対象回次・自動算定連携＆表示切替バー -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 text-[11px] text-slate-600">
                <div class="space-y-0.5">
                    <div>
                        ※ 自動算定 = <strong>全ブース・設備マスター（開催日ピーク最大） ＋ 全カラーコーン配置図（合計）</strong>
                    </div>
                    <div class="text-slate-500">
                        確定必要数が空欄の品目は自動算定値をそのまま使用します。品名クリックで詳細（コード・年次メモ・自動算定の内訳）を確認できます。
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    <a href="{{ route('equipments.requirements.index', ['festival_edition_id' => $selectedEdition->id]) }}"
                        class="px-2.5 py-1 rounded-lg font-bold transition {{ ! $onlyNeeded ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100' }}">
                        全品目表示
                    </a>
                    <a href="{{ route('equipments.requirements.index', ['festival_edition_id' => $selectedEdition->id, 'only_needed' => 1]) }}"
                        class="px-2.5 py-1 rounded-lg font-bold transition {{ $onlyNeeded ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100' }}">
                        必要数・在庫ありのみ
                    </a>

                    @if($canEdit)
                        <form method="POST" action="{{ route('equipments.requirements.sync-auto') }}" class="inline"
                            data-confirm="自動算定結果（会場配置＋配置図）を「{{ $selectedEdition->name }}」の必要数量へ反映しますか？&#10;（在庫数・持込数・メモは保持されます）">
                            @csrf
                            <input type="hidden" name="festival_edition_id" value="{{ $selectedEdition->id }}">
                            @if($onlyNeeded)
                                <input type="hidden" name="only_needed" value="1">
                            @endif
                            <button type="submit"
                                class="px-2.5 py-1 rounded-lg font-bold bg-white text-sky-700 border border-sky-300 hover:bg-sky-50 transition cursor-pointer">
                                🔄 自動算定を必要数量へ反映
                            </button>
                        </form>

                        @if($hasAnyItems)
                            <button type="submit" form="form-edition-equipments-bulk-save"
                                class="px-3 py-1 rounded-lg font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-2xs transition cursor-pointer">
                                💾 年次数量・在庫を一括保存
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            <!-- KPI サマリーカード（4列） -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                        <span>最終必要 合計品目 / 点数</span>
                        <span class="text-base">📦</span>
                    </div>
                    <div class="mt-1 flex items-baseline space-x-1.5">
                        <span class="text-2xl font-bold font-mono text-indigo-700">{{ $summary->totalRequiredItemCount }}</span>
                        <span class="text-xs text-slate-500">品目（計 {{ number_format($summary->totalRequiredQuantity) }}点）</span>
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500">
                        開催 {{ $summary->timetableCount }}日
                    </div>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                        <span>実行委員会備品</span>
                        <span class="text-base">🏛️</span>
                    </div>
                    <div class="mt-1 flex items-baseline space-x-1.5">
                        <span class="text-2xl font-bold font-mono text-emerald-700">{{ number_format($summary->committeeTotalQuantity) }}</span>
                        <span class="text-xs text-slate-500">点（{{ $summary->committeeItemCount }}品目）</span>
                    </div>
                    <div class="mt-1 text-[10px] {{ $summary->shortageItemCount > 0 ? 'text-rose-700 font-bold' : 'text-slate-500' }}">
                        @if($summary->shortageItemCount > 0)
                            ⚠️ 在庫・持込不足 {{ $summary->shortageItemCount }}品目あり
                        @else
                            倉庫搬出・会場展開対象
                        @endif
                    </div>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                        <span>提携レンタル会社手配</span>
                        <span class="text-base">🏢</span>
                    </div>
                    <div class="mt-1 flex items-baseline space-x-1.5">
                        <span class="text-2xl font-bold font-mono text-sky-700">{{ number_format($summary->rentalTotalQuantity) }}</span>
                        <span class="text-xs text-slate-500">点（{{ $summary->rentalItemCount }}品目）</span>
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500">
                        参考税抜: ¥{{ number_format($summary->rentalEstimatedSubtotalExclTax) }}
                    </div>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                        <span>カラーコーン合計</span>
                        <span class="text-base">🔺</span>
                    </div>
                    <div class="mt-1 flex items-baseline space-x-1">
                        <span class="text-2xl font-bold font-mono text-slate-800">{{ $summary->totalConeCount }}</span>
                        <span class="text-xs text-slate-500">個</span>
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500">全カラーコーン配置図の合算を自動反映</div>
                </div>
            </div>

            @if($canEdit && $hasAnyItems)
                <form id="form-edition-equipments-bulk-save" method="POST" action="{{ route('equipments.requirements.bulk-save') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="festival_edition_id" value="{{ $selectedEdition->id }}">
                    @if($onlyNeeded)
                        <input type="hidden" name="only_needed" value="1">
                    @endif
            @else
                <div class="space-y-4">
            @endif

            <!-- セクション1: 実行委員会備品 -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                    <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🏛️</span>
                        <span>実行委員会備品 — 年次必要数・在庫管理</span>
                    </span>
                    <span class="text-[11px] text-slate-500">
                        年次在庫数と必要数量を突合し、不足・余剰を判定します（保管場所・コード・メモ・内訳は品名クリックで表示）
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse" data-section="committee">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3">品名</th>
                                <th class="py-2.5 px-3">規格・寸法</th>
                                <th class="py-2.5 px-3 text-right">自動算定</th>
                                <th class="py-2.5 px-3 text-right">必要数量</th>
                                <th class="py-2.5 px-3 text-right">在庫数</th>
                                <th class="py-2.5 px-3 text-center">過不足</th>
                                @if($canEdit)
                                    <th class="py-2.5 px-3 text-right">操作</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($committeeItems as $item)
                                @php
                                    $idx = $rowIndex++;
                                    $presenter = \App\Presenters\EquipmentRequirementItemPresenter::make($item);
                                    $detailPayloadJson = json_encode($presenter->toDetailModalPayload(), JSON_UNESCAPED_UNICODE);
                                    $editPayloadJson = $canEdit ? json_encode($presenter->toEditModalPayload(), JSON_UNESCAPED_UNICODE) : null;
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition edition-equip-row"
                                    data-equipment-id="{{ $item->equipmentId }}"
                                    data-auto-qty="{{ $item->autoRequiredQuantity }}">
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="hidden" name="items[{{ $idx }}][equipment_id]" value="{{ $item->equipmentId }}">
                                        @endif
                                        <div class="inline-flex items-center space-x-1.5">
                                            <button type="button"
                                                class="btn-view-requirement font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                                data-requirement="{{ $detailPayloadJson }}">
                                                {{ $item->name }}
                                            </button>
                                            @if($presenter->hasEditionNotes())
                                                <span class="text-[11px] text-slate-400 shrink-0" title="年次メモあり">📝</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600">
                                        @if($item->specification)
                                            {{ $item->specification }}
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-500 whitespace-nowrap">
                                        {{ number_format($item->autoRequiredQuantity) }} {{ $item->unit }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        @if($canEdit)
                                            <div class="inline-flex items-center space-x-1">
                                                <input type="number"
                                                    name="items[{{ $idx }}][required_quantity]"
                                                    value="{{ $item->manualRequiredQuantity }}"
                                                    min="0"
                                                    max="99999"
                                                    placeholder="{{ $item->autoRequiredQuantity }}"
                                                    class="input-required-qty w-20 px-2 py-1 text-right font-mono font-bold bg-white border border-slate-300 rounded-md text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <span class="text-[11px] text-slate-500">{{ $item->unit }}</span>
                                            </div>
                                        @else
                                            <span class="font-mono font-bold {{ $item->totalRequiredQuantity > 0 ? 'text-emerald-800 text-sm' : 'text-slate-400' }}">
                                                {{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        @if($canEdit)
                                            <div class="inline-flex items-center space-x-1">
                                                <input type="number"
                                                    name="items[{{ $idx }}][stock_quantity]"
                                                    value="{{ $item->stockQuantity }}"
                                                    min="0"
                                                    max="99999"
                                                    placeholder="—"
                                                    class="input-supply-qty w-20 px-2 py-1 text-right font-mono font-bold bg-white border border-slate-300 rounded-md text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <span class="text-[11px] text-slate-500">{{ $item->unit }}</span>
                                            </div>
                                        @else
                                            <span class="font-mono font-bold text-slate-800">
                                                {{ $item->stockQuantity !== null ? number_format($item->stockQuantity).' '.$item->unit : '—' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <span class="badge-balance inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border {{ $presenter->shortageBadgeClasses() }}">
                                            {{ $presenter->formattedShortageOrSurplus() }}
                                        </span>
                                    </td>
                                    @if($canEdit)
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <button type="button"
                                                class="btn-edit-requirement inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-edit-requirement="{{ $editPayloadJson }}">
                                                <span>✏️</span>
                                                <span>編集</span>
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canEdit ? 7 : 6 }}" class="py-6 text-center text-slate-400">該当する実行委員会備品はありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- セクション2: レンタル機材 -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                    <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🏢</span>
                        <span>レンタル機材 — 年次必要数量・単価確認</span>
                    </span>
                    <span class="text-[11px] text-slate-500">
                        年次必要数量と現行参考単価の概算を確認します（コード・メモ・内訳は品名クリックで表示）
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse" data-section="rental">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3">品名</th>
                                <th class="py-2.5 px-3">規格・寸法</th>
                                <th class="py-2.5 px-3 text-right">自動算定</th>
                                <th class="py-2.5 px-3 text-right">必要数量</th>
                                <th class="py-2.5 px-3 text-right">単価 / 概算(税抜)</th>
                                @if($canEdit)
                                    <th class="py-2.5 px-3 text-right">操作</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($rentalItems as $item)
                                @php
                                    $idx = $rowIndex++;
                                    $presenter = \App\Presenters\EquipmentRequirementItemPresenter::make($item);
                                    $detailPayloadJson = json_encode($presenter->toDetailModalPayload(), JSON_UNESCAPED_UNICODE);
                                    $editPayloadJson = $canEdit ? json_encode($presenter->toEditModalPayload(), JSON_UNESCAPED_UNICODE) : null;
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition edition-equip-row"
                                    data-equipment-id="{{ $item->equipmentId }}"
                                    data-auto-qty="{{ $item->autoRequiredQuantity }}"
                                    data-unit-price="{{ $item->latestRentalUnitPrice ?? '' }}">
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="hidden" name="items[{{ $idx }}][equipment_id]" value="{{ $item->equipmentId }}">
                                        @endif
                                        <div class="inline-flex items-center space-x-1.5">
                                            <button type="button"
                                                class="btn-view-requirement font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                                data-requirement="{{ $detailPayloadJson }}">
                                                {{ $item->name }}
                                            </button>
                                            @if($presenter->hasEditionNotes())
                                                <span class="text-[11px] text-slate-400 shrink-0" title="年次メモあり">📝</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600">
                                        @if($item->specification)
                                            {{ $item->specification }}
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-500 whitespace-nowrap">
                                        {{ number_format($item->autoRequiredQuantity) }} {{ $item->unit }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        @if($canEdit)
                                            <div class="inline-flex items-center space-x-1">
                                                <input type="number"
                                                    name="items[{{ $idx }}][required_quantity]"
                                                    value="{{ $item->manualRequiredQuantity }}"
                                                    min="0"
                                                    max="99999"
                                                    placeholder="{{ $item->autoRequiredQuantity }}"
                                                    class="input-required-qty w-20 px-2 py-1 text-right font-mono font-bold bg-white border border-slate-300 rounded-md text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <span class="text-[11px] text-slate-500">{{ $item->unit }}</span>
                                            </div>
                                        @else
                                            <span class="font-mono font-bold {{ $item->totalRequiredQuantity > 0 ? 'text-indigo-800 text-sm' : 'text-slate-400' }}">
                                                {{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-700 whitespace-nowrap">
                                        @if($item->latestRentalUnitPrice !== null)
                                            <div>¥{{ number_format($item->latestRentalUnitPrice) }} / {{ $item->unit }}</div>
                                            <div class="rental-est-subtotal text-[10px] text-slate-500 {{ $item->totalRequiredQuantity > 0 ? '' : 'hidden' }}">
                                                概算 ¥{{ number_format($item->estimatedRentalSubtotal) }}
                                            </div>
                                        @else
                                            <span class="text-slate-400">単価未設定</span>
                                        @endif
                                    </td>
                                    @if($canEdit)
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <button type="button"
                                                class="btn-edit-requirement inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-edit-requirement="{{ $editPayloadJson }}">
                                                <span>✏️</span>
                                                <span>編集</span>
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canEdit ? 6 : 5 }}" class="py-6 text-center text-slate-400">該当するレンタル機材はありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- セクション3: 個人持込機材 -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                    <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🎒</span>
                        <span>個人持込機材 — 年次必要数・持込数管理</span>
                    </span>
                    <span class="text-[11px] text-slate-500">
                        所有者ごとの年次持込数と必要数量を管理します
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse" data-section="personal">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3">品名</th>
                                <th class="py-2.5 px-3">規格・寸法</th>
                                <th class="py-2.5 px-3">所有者 / 保管場所</th>
                                <th class="py-2.5 px-3 text-right">自動算定</th>
                                <th class="py-2.5 px-3 text-right">必要数量</th>
                                <th class="py-2.5 px-3 text-right">持込数</th>
                                <th class="py-2.5 px-3 text-center">過不足</th>
                                @if($canEdit)
                                    <th class="py-2.5 px-3 text-right">操作</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($personalItems as $item)
                                @php
                                    $idx = $rowIndex++;
                                    $presenter = \App\Presenters\EquipmentRequirementItemPresenter::make($item);
                                    $detailPayloadJson = json_encode($presenter->toDetailModalPayload(), JSON_UNESCAPED_UNICODE);
                                    $editPayloadJson = $canEdit ? json_encode($presenter->toEditModalPayload(), JSON_UNESCAPED_UNICODE) : null;
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition edition-equip-row"
                                    data-equipment-id="{{ $item->equipmentId }}"
                                    data-auto-qty="{{ $item->autoRequiredQuantity }}">
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="hidden" name="items[{{ $idx }}][equipment_id]" value="{{ $item->equipmentId }}">
                                        @endif
                                        <div class="inline-flex items-center space-x-1.5">
                                            <button type="button"
                                                class="btn-view-requirement font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                                data-requirement="{{ $detailPayloadJson }}">
                                                {{ $item->name }}
                                            </button>
                                            @if($presenter->hasEditionNotes())
                                                <span class="text-[11px] text-slate-400 shrink-0" title="年次メモあり">📝</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600">
                                        @if($item->specification)
                                            {{ $item->specification }}
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-[11px] text-slate-600">
                                        <div class="font-bold text-amber-900">👤 {{ $item->ownerStaffName ?? '未設定' }}</div>
                                        <div class="text-[10px] text-slate-500">📍 {{ $item->storageLocationName }}</div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-500 whitespace-nowrap">
                                        {{ number_format($item->autoRequiredQuantity) }} {{ $item->unit }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        @if($canEdit)
                                            <div class="inline-flex items-center space-x-1">
                                                <input type="number"
                                                    name="items[{{ $idx }}][required_quantity]"
                                                    value="{{ $item->manualRequiredQuantity }}"
                                                    min="0"
                                                    max="99999"
                                                    placeholder="{{ $item->autoRequiredQuantity }}"
                                                    class="input-required-qty w-20 px-2 py-1 text-right font-mono font-bold bg-white border border-slate-300 rounded-md text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <span class="text-[11px] text-slate-500">{{ $item->unit }}</span>
                                            </div>
                                        @else
                                            <span class="font-mono font-bold {{ $item->totalRequiredQuantity > 0 ? 'text-amber-800 text-sm' : 'text-slate-400' }}">
                                                {{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        @if($canEdit)
                                            <div class="inline-flex items-center space-x-1">
                                                <input type="number"
                                                    name="items[{{ $idx }}][bring_in_quantity]"
                                                    value="{{ $item->bringInQuantity }}"
                                                    min="0"
                                                    max="99999"
                                                    placeholder="—"
                                                    class="input-supply-qty w-20 px-2 py-1 text-right font-mono font-bold bg-white border border-slate-300 rounded-md text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <span class="text-[11px] text-slate-500">{{ $item->unit }}</span>
                                            </div>
                                        @else
                                            <span class="font-mono font-bold text-slate-800">
                                                {{ $item->bringInQuantity !== null ? number_format($item->bringInQuantity).' '.$item->unit : '—' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <span class="badge-balance inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border {{ $presenter->shortageBadgeClasses() }}">
                                            {{ $presenter->formattedShortageOrSurplus() }}
                                        </span>
                                    </td>
                                    @if($canEdit)
                                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                            <button type="button"
                                                class="btn-edit-requirement inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-edit-requirement="{{ $editPayloadJson }}">
                                                <span>✏️</span>
                                                <span>編集</span>
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canEdit ? 8 : 7 }}" class="py-6 text-center text-slate-400">該当する個人持込機材はありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($canEdit && $hasAnyItems)
                    <div class="flex justify-end">
                        <button type="submit"
                            class="px-4 py-2 rounded-xl font-bold text-xs bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition cursor-pointer">
                            💾 年次数量・在庫を一括保存
                        </button>
                    </div>
                </form>
            @else
                </div>
            @endif
        @endif

    </div>

    @if($selectedEdition)
        @include('equipments.partials.requirement-modals')
    @endif

    @vite(['resources/js/equipment-requirements.js'])
</x-layouts.app>
