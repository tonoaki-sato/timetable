<x-layouts.app title="年次 資機材必要数・在庫管理">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            title="年次 資機材必要数・在庫管理"
            icon="🧮"
            description="開催回次ごとの必要数量・在庫数（委員会備品）・持込数（個人持込）と自動算定結果を管理します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">🗂️ マスター管理</span>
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
                    <x-ui.button variant="header-action" :href="route('equipments.requirements.export-pdf', ['festival_edition_id' => $selectedEdition->id])" target="_blank">
                        <span>🖨️</span>
                        <span>必要数PDF</span>
                    </x-ui.button>
                @endif
                <x-ui.button variant="header-action" :href="route('equipments.index')">
                    <span>🔧</span>
                    <span>機材・備品一覧</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <x-section-tabs
            label="機材・拠点・会場セクション"
            active="requirements"
            :tabs="[
                ['key' => 'requirements', 'label' => '年次必要数・在庫', 'icon' => '🧮', 'url' => route('equipments.requirements.index', $selectedEdition ? ['festival_edition_id' => $selectedEdition->id] : [])],
                ['key' => 'equipments', 'label' => '機材・備品', 'icon' => '📦', 'url' => route('equipments.index')],
                ['key' => 'locations', 'label' => '拠点マスター', 'icon' => '📍', 'url' => route('locations.index')],
                ['key' => 'layout-areas', 'label' => '会場エリア', 'icon' => '📐', 'url' => route('layout-areas.index')],
                ['key' => 'site-base-maps', 'label' => '白地図マスター', 'icon' => '🗾', 'url' => route('site-base-maps.index')],
            ]" />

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
                $rowIndex = 0;
            @endphp

            <!-- 対象回次・自動算定連携＆表示切替バー -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 text-[11px] text-slate-600">
                <div class="space-y-0.5">
                    <div>
                        ※ 自動算定 = <strong>ござ市確定申込分</strong>（全日程貸出） ＋ <strong>開催日ピーク最大分</strong>（非ござ市ブース・設備 ＋ カラーコーン配置図 ＋ 消火器算定）
                    </div>
                    <div class="text-slate-500">
                        確定必要数が空欄の品目は自動算定値をそのまま使用します。手入力または「自動算定を必要数量へ反映」で年次値として保存できます。
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    @if($editions->count() > 1)
                        <form method="GET" action="{{ route('equipments.requirements.index') }}" class="inline-flex items-center space-x-1">
                            @if($onlyNeeded)
                                <input type="hidden" name="only_needed" value="1">
                            @endif
                            <label for="edition-select-switcher" class="sr-only">開催回次切替</label>
                            <select id="edition-select-switcher" name="festival_edition_id"
                                class="px-2 py-1 bg-white border border-slate-300 rounded-lg text-[11px] font-bold text-slate-700">
                                @foreach($editions as $ed)
                                    <option value="{{ $ed->id }}" {{ $ed->id === $selectedEdition->id ? 'selected' : '' }}>
                                        {{ $ed->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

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
                            data-confirm="自動算定結果（ござ市＋会場配置＋配置図＋消火器）を「{{ $selectedEdition->name }}」の必要数量へ反映しますか？&#10;（在庫数・持込数・メモは保持されます）">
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

                        <button type="submit" form="form-edition-equipments-bulk-save"
                            class="px-3 py-1 rounded-lg font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-2xs transition cursor-pointer">
                            💾 年次数量・在庫を一括保存
                        </button>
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
                        開催 {{ $summary->timetableCount }}日 ／ ござ市確定 {{ $summary->approvedGozaApplicationCount }}件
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
                    <div class="mt-1 text-[10px] text-slate-500 flex items-center justify-between">
                        <span>参考税抜: ¥{{ number_format($summary->rentalEstimatedSubtotalExclTax) }}</span>
                        <a href="{{ route('logistics.rentals.index', ['festival_edition_id' => $selectedEdition->id]) }}" class="text-indigo-600 font-bold hover:underline">見積へ →</a>
                    </div>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                    <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                        <span>消火器 / カラーコーン最大日</span>
                        <span class="text-base">🧯</span>
                    </div>
                    <div class="mt-1 flex items-baseline space-x-2">
                        <span class="text-2xl font-bold font-mono text-red-700">{{ $summary->maxExtinguisherCount }}<span class="text-xs font-normal text-slate-500 ml-0.5">本</span></span>
                        <span class="text-slate-300">/</span>
                        <span class="text-xl font-bold font-mono text-slate-800">{{ $summary->maxConeCount }}<span class="text-xs font-normal text-slate-500 ml-0.5">個</span></span>
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500">消火器4ルール算定・配置図より自動反映</div>
                </div>
            </div>

            @if($canEdit)
                <form id="form-edition-equipments-bulk-save" method="POST" action="{{ route('equipments.requirements.bulk-save') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="festival_edition_id" value="{{ $selectedEdition->id }}">
                    @if($onlyNeeded)
                        <input type="hidden" name="only_needed" value="1">
                    @endif
            @endif

            <!-- セクション1: 実行委員会備品 -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                    <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🏛️</span>
                        <span>実行委員会備品 — 年次必要数・在庫管理</span>
                    </span>
                    <span class="text-[11px] text-slate-500">
                        保管場所ごとの年次在庫数と必要数量を突合し、不足・余剰を判定します
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3">品名 / 規格・寸法</th>
                                <th class="py-2.5 px-3">保管場所</th>
                                <th class="py-2.5 px-3 text-right">自動算定</th>
                                <th class="py-2.5 px-3 text-right">必要数量</th>
                                <th class="py-2.5 px-3 text-right">在庫数</th>
                                <th class="py-2.5 px-3 text-center">過不足</th>
                                <th class="py-2.5 px-3">年次メモ</th>
                                <th class="py-2.5 px-3">自動算定の内訳</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($committeeItems as $item)
                                @php
                                    $idx = $rowIndex++;
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition edition-equip-row" data-auto-qty="{{ $item->autoRequiredQuantity }}">
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="hidden" name="items[{{ $idx }}][equipment_id]" value="{{ $item->equipmentId }}">
                                        @endif
                                        <div class="flex items-center space-x-1.5">
                                            @if($item->code)
                                                <span class="font-mono text-[10px] px-1.5 py-0.2 rounded bg-slate-100 border border-slate-300 text-slate-700">{{ $item->code }}</span>
                                            @endif
                                            <span class="font-bold text-slate-900">{{ $item->name }}</span>
                                        </div>
                                        @if($item->specification)
                                            <div class="text-[10px] text-slate-500 mt-0.5">{{ $item->specification }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                                        {{ $item->storageLocationName }}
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
                                        <span class="badge-balance inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border {{ $item->shortageOrSurplus === null ? 'bg-slate-50 text-slate-400 border-slate-200' : ($item->shortageOrSurplus < 0 ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') }}">
                                            @if($item->shortageOrSurplus === null)
                                                —
                                            @elseif($item->shortageOrSurplus > 0)
                                                +{{ $item->shortageOrSurplus }}
                                            @else
                                                {{ $item->shortageOrSurplus }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="text"
                                                name="items[{{ $idx }}][notes]"
                                                value="{{ $item->editionNotes }}"
                                                maxlength="255"
                                                placeholder="破損・買足し等"
                                                class="w-36 px-2 py-1 bg-white border border-slate-300 rounded-md text-[11px] text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        @else
                                            <span class="text-[11px] text-slate-600">{{ $item->editionNotes ?: '—' }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-[11px] text-slate-600 space-y-0.5">
                                        @forelse($item->breakdowns as $b)
                                            <div>
                                                •
                                                @if(!empty($b['url']))
                                                    <a href="{{ $b['url'] }}" class="text-indigo-700 hover:underline font-medium">{{ $b['label'] }}</a>
                                                @else
                                                    <span class="font-medium">{{ $b['label'] }}</span>
                                                @endif
                                                : <strong class="font-mono text-slate-900">{{ $b['quantity'] }}{{ $b['unit'] }}</strong>
                                                @if(!empty($b['detail']))
                                                    <span class="text-[10px] text-slate-400">({{ $b['detail'] }})</span>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-slate-400">使用計画なし</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-slate-400">該当する実行委員会備品はありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- セクション2: レンタル機材 -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🏢</span>
                        <span>レンタル機材 — 年次必要数量・単価確認</span>
                    </span>
                    <a href="{{ route('logistics.rentals.index', ['festival_edition_id' => $selectedEdition->id]) }}"
                        class="text-[11px] font-bold text-indigo-700 hover:text-indigo-900 hover:underline">
                        💴 レンタル数量・料金管理（発注書・諸経費）へ →
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3">品名 / 規格・寸法</th>
                                <th class="py-2.5 px-3 text-right">自動算定</th>
                                <th class="py-2.5 px-3 text-right">必要数量</th>
                                <th class="py-2.5 px-3 text-right">単価 / 概算(税抜)</th>
                                <th class="py-2.5 px-3">年次メモ</th>
                                <th class="py-2.5 px-3">自動算定の内訳</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($rentalItems as $item)
                                @php
                                    $idx = $rowIndex++;
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition edition-equip-row" data-auto-qty="{{ $item->autoRequiredQuantity }}">
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="hidden" name="items[{{ $idx }}][equipment_id]" value="{{ $item->equipmentId }}">
                                        @endif
                                        <div class="flex items-center space-x-1.5">
                                            @if($item->code)
                                                <span class="font-mono text-[10px] px-1.5 py-0.2 rounded bg-slate-100 border border-slate-300 text-slate-700">{{ $item->code }}</span>
                                            @endif
                                            <span class="font-bold text-slate-900">{{ $item->name }}</span>
                                        </div>
                                        @if($item->specification)
                                            <div class="text-[10px] text-slate-500 mt-0.5">{{ $item->specification }}</div>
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
                                            @if($item->totalRequiredQuantity > 0)
                                                <div class="text-[10px] text-slate-500">概算 ¥{{ number_format($item->estimatedRentalSubtotal) }}</div>
                                            @endif
                                        @else
                                            <span class="text-slate-400">単価未設定</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="text"
                                                name="items[{{ $idx }}][notes]"
                                                value="{{ $item->editionNotes }}"
                                                maxlength="255"
                                                placeholder="手配補足・メモ"
                                                class="w-36 px-2 py-1 bg-white border border-slate-300 rounded-md text-[11px] text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        @else
                                            <span class="text-[11px] text-slate-600">{{ $item->editionNotes ?: '—' }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-[11px] text-slate-600 space-y-0.5">
                                        @forelse($item->breakdowns as $b)
                                            <div>
                                                •
                                                @if(!empty($b['url']))
                                                    <a href="{{ $b['url'] }}" class="text-indigo-700 hover:underline font-medium">{{ $b['label'] }}</a>
                                                @else
                                                    <span class="font-medium">{{ $b['label'] }}</span>
                                                @endif
                                                : <strong class="font-mono text-slate-900">{{ $b['quantity'] }}{{ $b['unit'] }}</strong>
                                                @if(!empty($b['detail']))
                                                    <span class="text-[10px] text-slate-400">({{ $b['detail'] }})</span>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-slate-400">使用計画なし</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-slate-400">該当するレンタル機材はありません。</td>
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
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3">品名 / 規格・寸法</th>
                                <th class="py-2.5 px-3">所有者 / 保管場所</th>
                                <th class="py-2.5 px-3 text-right">自動算定</th>
                                <th class="py-2.5 px-3 text-right">必要数量</th>
                                <th class="py-2.5 px-3 text-right">持込数</th>
                                <th class="py-2.5 px-3 text-center">過不足</th>
                                <th class="py-2.5 px-3">年次メモ</th>
                                <th class="py-2.5 px-3">自動算定の内訳</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($personalItems as $item)
                                @php
                                    $idx = $rowIndex++;
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition edition-equip-row" data-auto-qty="{{ $item->autoRequiredQuantity }}">
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="hidden" name="items[{{ $idx }}][equipment_id]" value="{{ $item->equipmentId }}">
                                        @endif
                                        <span class="font-bold text-slate-900">{{ $item->name }}</span>
                                        @if($item->specification)
                                            <div class="text-[10px] text-slate-500 mt-0.5">{{ $item->specification }}</div>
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
                                        <span class="badge-balance inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border {{ $item->shortageOrSurplus === null ? 'bg-slate-50 text-slate-400 border-slate-200' : ($item->shortageOrSurplus < 0 ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') }}">
                                            @if($item->shortageOrSurplus === null)
                                                —
                                            @elseif($item->shortageOrSurplus > 0)
                                                +{{ $item->shortageOrSurplus }}
                                            @else
                                                {{ $item->shortageOrSurplus }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        @if($canEdit)
                                            <input type="text"
                                                name="items[{{ $idx }}][notes]"
                                                value="{{ $item->editionNotes }}"
                                                maxlength="255"
                                                placeholder="持込方法等"
                                                class="w-36 px-2 py-1 bg-white border border-slate-300 rounded-md text-[11px] text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        @else
                                            <span class="text-[11px] text-slate-600">{{ $item->editionNotes ?: '—' }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-[11px] text-slate-600">
                                        @forelse($item->breakdowns as $b)
                                            <div>• {{ $b['label'] }}: <strong class="font-mono">{{ $b['quantity'] }}{{ $b['unit'] }}</strong></div>
                                        @empty
                                            <span class="text-slate-400">使用計画なし</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-slate-400">該当する個人持込機材はありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($canEdit)
                    <div class="flex justify-end">
                        <button type="submit"
                            class="px-4 py-2 rounded-xl font-bold text-xs bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition cursor-pointer">
                            💾 年次数量・在庫を一括保存
                        </button>
                    </div>
                </form>
            @endif

            <!-- 開催日別 自動算定サマリー -->
            @if(!empty($dailyBreakdown))
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-2.5 text-xs">
                    <div class="font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>📐</span>
                        <span>開催日別 自動算定サマリー（会場配置・カラーコーン配置図・消火器算定）</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($dailyBreakdown as $day)
                            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-800">
                                        {{ $day['target_date'] ? substr($day['target_date'], 5).' ' : '' }}{{ $day['name'] }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        ブース・設備機材: <strong class="font-mono text-slate-800">{{ $day['booth_equipment_qty'] }}点</strong>
                                        ／ コーン配置: <strong class="font-mono text-slate-800">{{ $day['cone_counts']['safety_cone'] ?? 0 }}個</strong>
                                        ／ 消火器: <strong class="font-mono text-red-700">{{ $day['extinguisher_count'] }}本</strong>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-1.5 text-[11px] font-bold">
                                    <a href="{{ route('timetables.layouts.index', $day['timetable_id']) }}" class="px-2 py-1 rounded bg-white border border-slate-300 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition">会場配置</a>
                                    <a href="{{ route('timetables.cone-maps.editor', $day['timetable_id']) }}" class="px-2 py-1 rounded bg-white border border-slate-300 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition">コーン図面</a>
                                    <a href="{{ route('timetables.goza.extinguishers.index', $day['timetable_id']) }}" class="px-2 py-1 rounded bg-white border border-slate-300 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition">消火器算定</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

    </div>

    @if($selectedEdition && auth()->user()?->can('update', App\Models\Equipment::class) && $sourceEditions->isNotEmpty())
        <!-- 過去回次からコピー モーダル -->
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

    @vite(['resources/js/equipment-requirements.js'])
</x-layouts.app>
