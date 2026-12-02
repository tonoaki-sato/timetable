<x-layouts.app title="年次 資機材必要数一覧">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            title="年次 資機材必要数一覧"
            icon="🧮"
            description="ござ市確定申込・現場配置（非ござ市）・カラーコーン配置図・消火器算定から開催回次ごとの最終必要数を自動集計します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">🗂️ マスター管理</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🧮 年次 資機材必要数一覧</span>
            </x-slot:breadcrumbs>

            @if($selectedEdition)
                <x-slot:badges>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 whitespace-nowrap">
                        🗓️ {{ $selectedEdition->name }}
                    </span>
                </x-slot:badges>
            @endif

            <x-slot:actions>
                @if($selectedEdition)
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
                    <span>資機材マスター</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <x-section-tabs
            label="機材・拠点・会場セクション"
            active="requirements"
            :tabs="[
                ['key' => 'requirements', 'label' => '年次必要数一覧', 'icon' => '🧮', 'url' => route('equipments.requirements.index', $selectedEdition ? ['festival_edition_id' => $selectedEdition->id] : [])],
                ['key' => 'equipments', 'label' => '機材・備品', 'icon' => '📦', 'url' => route('equipments.index')],
                ['key' => 'locations', 'label' => '拠点マスター', 'icon' => '📍', 'url' => route('locations.index')],
                ['key' => 'layout-areas', 'label' => '会場エリア', 'icon' => '📐', 'url' => route('layout-areas.index')],
                ['key' => 'site-base-maps', 'label' => '白地図マスター', 'icon' => '🗾', 'url' => route('site-base-maps.index')],
            ]" />

        @if(! $selectedEdition)
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-slate-500 space-y-2 text-xs">
                <span class="text-3xl block">🗓️</span>
                <p class="font-bold text-slate-700">開催回次がまだ登録されていません</p>
                <p>開催回次管理画面から対象年度・開催回次を登録してください。</p>
            </div>
        @else
            <!-- 対象回次インフォ＆表示切替バー -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                <span>
                    ※ 最終必要数 = <strong>ござ市確定申込分</strong>（全日程貸出） ＋ <strong>開催日ピーク最大分</strong>（非ござ市ブース・設備 ＋ カラーコーン配置図 ＋ 消火器算定）
                </span>
                <div class="inline-flex items-center space-x-1.5 shrink-0">
                    <a href="{{ route('equipments.requirements.index', ['festival_edition_id' => $selectedEdition->id]) }}"
                        class="px-2.5 py-1 rounded-lg font-bold transition {{ ! $onlyNeeded ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100' }}">
                        全品目表示
                    </a>
                    <a href="{{ route('equipments.requirements.index', ['festival_edition_id' => $selectedEdition->id, 'only_needed' => 1]) }}"
                        class="px-2.5 py-1 rounded-lg font-bold transition {{ $onlyNeeded ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100' }}">
                        必要数あり（1以上）のみ
                    </a>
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
                        <span>実行委員会用意（自前保有）</span>
                        <span class="text-base">🏛️</span>
                    </div>
                    <div class="mt-1 flex items-baseline space-x-1.5">
                        <span class="text-2xl font-bold font-mono text-emerald-700">{{ number_format($summary->committeeTotalQuantity) }}</span>
                        <span class="text-xs text-slate-500">点（{{ $summary->committeeItemCount }}品目）</span>
                    </div>
                    <div class="mt-1 text-[10px] text-slate-500">倉庫搬出・会場展開対象</div>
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

            <!-- セクション1: 実行委員会用意（自前保有）資機材 -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                    <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🏛️</span>
                        <span>実行委員会用意（自前保有）資機材 — 年次必要数一覧</span>
                    </span>
                    <span class="text-[11px] text-slate-500">
                        ござ市貸出確定分 ＋ 各運行日の会場配置・配置図最大数の自動集計
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3">資材コード / 品目名</th>
                                <th class="py-2.5 px-3">保管場所</th>
                                <th class="py-2.5 px-3 text-right">最終必要数</th>
                                <th class="py-2.5 px-3">必要数の内訳・算出元</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($committeeItems as $item)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-2.5 px-3">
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
                                    <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $item->totalRequiredQuantity > 0 ? 'text-emerald-800 text-sm' : 'text-slate-400' }}">
                                        {{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}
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
                                    <td colspan="4" class="py-6 text-center text-slate-400">該当する実行委員会用意資機材はありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- セクション2: 提携レンタル会社手配 資機材 -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🏢</span>
                        <span>提携レンタル会社手配 資機材 — 年次必要数一覧</span>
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
                                <th class="py-2.5 px-3">資材コード / 品目名</th>
                                <th class="py-2.5 px-3">規格・サイズ</th>
                                <th class="py-2.5 px-3 text-right">最終必要数</th>
                                <th class="py-2.5 px-3 text-right">参考単価 / 概算(税抜)</th>
                                <th class="py-2.5 px-3">必要数の内訳・算出元</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($rentalItems as $item)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-2.5 px-3">
                                        <div class="flex items-center space-x-1.5">
                                            @if($item->code)
                                                <span class="font-mono text-[10px] px-1.5 py-0.2 rounded bg-slate-100 border border-slate-300 text-slate-700">{{ $item->code }}</span>
                                            @endif
                                            <span class="font-bold text-slate-900">{{ $item->name }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-[11px] text-slate-600">
                                        {{ $item->specification ?: '標準' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $item->totalRequiredQuantity > 0 ? 'text-indigo-800 text-sm' : 'text-slate-400' }}">
                                        {{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}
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
                                    <td colspan="5" class="py-6 text-center text-slate-400">該当するレンタル手配資機材はありません。</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- セクション3: 私物（個人持ち込み）資機材（登録がある場合のみ表示） -->
            @if(!empty($personalItems))
                <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                            <span>🎒</span>
                            <span>私物（個人持ち込み）資機材 — 年次必要数一覧</span>
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                    <th class="py-2.5 px-3">資材コード / 品目名</th>
                                    <th class="py-2.5 px-3">保管・持込</th>
                                    <th class="py-2.5 px-3 text-right">最終必要数</th>
                                    <th class="py-2.5 px-3">必要数の内訳・算出元</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($personalItems as $item)
                                    <tr class="hover:bg-slate-50/60 transition">
                                        <td class="py-2.5 px-3">
                                            <span class="font-bold text-slate-900">{{ $item->name }}</span>
                                            @if($item->specification)
                                                <div class="text-[10px] text-slate-500 mt-0.5">{{ $item->specification }}</div>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-[11px] text-slate-600">{{ $item->storageLocationName }}</td>
                                        <td class="py-2.5 px-3 text-right font-mono font-bold {{ $item->totalRequiredQuantity > 0 ? 'text-amber-800 text-sm' : 'text-slate-400' }}">
                                            {{ number_format($item->totalRequiredQuantity) }} {{ $item->unit }}
                                        </td>
                                        <td class="py-2.5 px-3 text-[11px] text-slate-600">
                                            @forelse($item->breakdowns as $b)
                                                <div>• {{ $b['label'] }}: <strong class="font-mono">{{ $b['quantity'] }}{{ $b['unit'] }}</strong></div>
                                            @empty
                                                <span class="text-slate-400">使用計画なし</span>
                                            @endforelse
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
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
</x-layouts.app>
