<x-layouts.app :title="($edition ? $edition->name . ' ' : '') . 'ブース・設備マスター'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <!-- ページヘッダー -->
        <x-page-header
            title="{{ $edition ? $edition->name . ' ' : '' }}ブース・設備マスター"
            icon="🗂️"
            description="開催年次ごとの出店ブース・現場設備の基本台帳、参加日程、ござ市コマ割当、資機材を一元管理します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('festival-editions.index') }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>🗓️</span>
                    <span>開催回次一覧</span>
                </a>
                @if($edition)
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-600 font-medium truncate">{{ $edition->name }}</span>
                @endif
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🗂️ ブース・設備マスター</span>
            </x-slot:breadcrumbs>

            @if($edition)
                @php
                    $siteMapUrl = $activeBoothSiteMap
                        ? route('site-maps.editor', $activeBoothSiteMap)
                        : route('site-maps.index', ['festival_edition_id' => $edition->id, 'map_type' => 'booth_facility']);
                @endphp
                <x-slot:actions>
                    <x-ui.button variant="header-action" :href="$siteMapUrl">
                        <span>🎨</span>
                        <span>白地図エディタへ{{ $summary->unplacedCount > 0 ? '（未配置 ' . $summary->unplacedCount . '件）' : '（配置完了）' }}</span>
                    </x-ui.button>
                    @if($otherEditions->isNotEmpty())
                        <x-ui.button variant="header-action" id="btnOpenCopyMastersModal">
                            <span>📋</span>
                            <span>別回次から複製</span>
                        </x-ui.button>
                    @endif
                    @can('create', App\Models\BoothFacilityMaster::class)
                        <x-ui.button variant="header-action" id="btnOpenCreateMasterModal" data-store-url="{{ route('booth-facility-masters.store') }}">
                            <span>➕</span>
                            <span>新規マスター登録</span>
                        </x-ui.button>
                    @endcan
                </x-slot:actions>
            @endif
        </x-page-header>

        <x-ui.validation-errors title="入力内容をご確認ください" />

        @if(!$edition)
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs">
                <x-ui.empty-state
                    icon="🗓️"
                    title="開催回次が登録されていません。"
                    description="先に開催回次管理から開催年次を登録してください。">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="route('festival-editions.index')">
                            開催回次管理へ
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            <!-- 折りたたみ式 区分・参加日程・エリア別集計サマリー -->
            @include('booth_facility_masters.partials.summary', [
                'edition' => $edition,
                'summary' => $summary,
                'areas' => $areas,
                'participationDays' => $participationDays,
                'unassignedApprovedCount' => $unassignedApprovedCount,
            ])

            <!-- 検索・絞り込みバー -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-3">
                <!-- 大区分グループ ＆ 参加日程 ＆ 図面配置状況クイックチップ -->
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-slate-600 flex items-center mr-1">
                            <span>🏷️ 対象種別:</span>
                        </span>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs" id="group-filter-buttons">
                            <button type="button" data-group-filter="all" class="group-filter-btn px-2.5 py-1 rounded-md font-bold transition cursor-pointer {{ ($filter->group ?? '') === '' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                すべて表示 (全{{ $summary->totalMasters }})
                            </button>
                            <button type="button" data-group-filter="booth" class="group-filter-btn px-2.5 py-1 rounded-md font-bold transition flex items-center space-x-1 cursor-pointer {{ ($filter->group ?? '') === 'booth' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                <span>🎪</span>
                                <span>出店ブース ({{ $summary->totalBooths }})</span>
                            </button>
                            <button type="button" data-group-filter="facility" class="group-filter-btn px-2.5 py-1 rounded-md font-bold transition flex items-center space-x-1 cursor-pointer {{ ($filter->group ?? '') === 'facility' ? 'bg-white text-cyan-800 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                <span>🚰</span>
                                <span>現場設備 ({{ $summary->totalFacilities }})</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-slate-600 flex items-center">
                            <span>📅 参加日程:</span>
                        </span>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs" id="participation-day-filter-buttons">
                            <button type="button" data-participation-filter="all" class="participation-filter-btn px-2.5 py-1 rounded-md font-bold transition cursor-pointer {{ ($filter->participationDays ?? '') === '' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                すべて
                            </button>
                            @foreach($participationDays as $pDay)
                                <button type="button" data-participation-filter="{{ $pDay->value }}" class="participation-filter-btn px-2.5 py-1 rounded-md font-bold transition cursor-pointer {{ ($filter->participationDays ?? '') === $pDay->value ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                    {{ $pDay->icon() }} {{ $pDay->label() }} ({{ $summary->participationDayCounts[$pDay->value] ?? 0 }})
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-slate-600 flex items-center">
                            <span>🗺️ 会場図面:</span>
                        </span>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs" id="placement-status-filter-buttons">
                            <button type="button" data-placement-filter="all" class="placement-filter-btn px-2.5 py-1 rounded-md font-bold transition cursor-pointer {{ ($filter->placementStatus ?? '') === '' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                すべて
                            </button>
                            <button type="button" data-placement-filter="placed" class="placement-filter-btn px-2.5 py-1 rounded-md font-bold transition cursor-pointer {{ ($filter->placementStatus ?? '') === 'placed' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                🗺️ 配置済 ({{ $summary->placedCount }})
                            </button>
                            <button type="button" data-placement-filter="unplaced" class="placement-filter-btn px-2.5 py-1 rounded-md font-bold transition cursor-pointer {{ ($filter->placementStatus ?? '') === 'unplaced' ? 'bg-white text-amber-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                ⬜ 未配置 ({{ $summary->unplacedCount }})
                            </button>
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('booth-facility-masters.index') }}" id="filterForm">
                    <input type="hidden" name="group" id="hiddenFilterGroup" value="{{ $filter->group ?? '' }}">
                    <input type="hidden" name="participation_days" id="hiddenParticipationDays" value="{{ $filter->participationDays ?? '' }}">
                    <input type="hidden" name="placement_status" id="hiddenPlacementStatus" value="{{ $filter->placementStatus ?? '' }}">
                    @if(request('sort'))
                        <input type="hidden" name="sort" value="{{ request('sort') }}">
                    @endif
                    @if(request('direction'))
                        <input type="hidden" name="direction" value="{{ request('direction') }}">
                    @endif

                    <div class="flex flex-wrap items-center gap-2">
                        <!-- 開催回次切替 -->
                        <div class="flex items-center space-x-1 text-xs">
                            <span class="text-slate-500 font-bold whitespace-nowrap">開催回次:</span>
                            <select name="festival_edition_id" id="filterEditionId" class="bg-white border border-slate-300 rounded-lg text-xs font-bold py-1 px-2 text-slate-800 focus:outline-hidden focus:ring-1 focus:ring-indigo-500">
                                @foreach($editions as $ed)
                                    <option value="{{ $ed->id }}" {{ (int) $edition->id === (int) $ed->id ? 'selected' : '' }}>
                                        {{ $ed->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- エリア絞り込み -->
                        <div class="flex items-center space-x-1 text-xs">
                            <span class="text-slate-500 font-bold whitespace-nowrap">エリア:</span>
                            <select name="area_id" id="filterAreaId" class="bg-slate-50 border border-slate-300 rounded-lg text-xs py-1 px-2 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-indigo-500">
                                <option value="">全エリア ({{ $summary->totalMasters }})</option>
                                @foreach($areas as $area)
                                    <option value="{{ $area->id }}" {{ $filter->areaId === $area->id ? 'selected' : '' }}>
                                        {{ $area->name }}{{ !$area->is_active ? '（無効）' : '' }} ({{ $summary->areaTotals[$area->id] ?? 0 }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 区分絞り込み -->
                        <div class="flex items-center space-x-1 text-xs">
                            <span class="text-slate-500 font-bold whitespace-nowrap">区分:</span>
                            <select name="category" id="filterCategory" class="bg-slate-50 border border-slate-300 rounded-lg text-xs py-1 px-2 text-slate-800 focus:bg-white focus:outline-hidden focus:ring-1 focus:ring-indigo-500">
                                <option value="">全区分</option>
                                <optgroup label="出店ブース区分">
                                    @foreach($boothCategories as $cat)
                                        <option value="{{ $cat->value }}" {{ $filter->category === $cat->value ? 'selected' : '' }}>
                                            {{ $cat->icon() }} {{ $cat->label() }}
                                        </option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="現場設備区分">
                                    @foreach($facilityCategories as $fac)
                                        <option value="{{ $fac->value }}" {{ $filter->category === $fac->value ? 'selected' : '' }}>
                                            {{ $fac->icon() }} {{ $fac->label() }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            </select>
                        </div>

                        <!-- キーワード検索 -->
                        <div class="relative flex-1 min-w-[220px]">
                            <label for="filterSearch" class="sr-only">キーワード検索</label>
                            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none" aria-hidden="true">🔍</span>
                            <input type="search" id="filterSearch" name="search" value="{{ $filter->search ?? '' }}" placeholder="名称・出店者名・設置場所・備考で検索..."
                                class="w-full pl-8 pr-2.5 bg-white border border-slate-300 rounded-lg text-xs py-1 text-slate-800 focus:outline-hidden focus:ring-1 focus:ring-indigo-500 placeholder:text-slate-400">
                        </div>

                        @if($filter->areaId !== null || $filter->group !== null || $filter->category !== null || $filter->participationDays !== null || $filter->placementStatus !== null || $filter->search !== null)
                            <a href="{{ route('booth-facility-masters.index', ['festival_edition_id' => $edition->id]) }}" class="px-2.5 py-1 bg-white border border-slate-300 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-medium transition shrink-0">
                                クリア
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- ブース・設備マスター一覧テーブル -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-700 flex items-center space-x-1.5">
                        <span>📋</span>
                        <span>マスター台帳一覧（全{{ $masters->total() }}件）</span>
                    </span>
                    <span class="text-slate-500 font-mono">
                        {{ $masters->firstItem() ?? 0 }} - {{ $masters->lastItem() ?? 0 }} 件を表示
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <x-ui.sortable-th column="name" label="名称 / 出店者" defaultSort="default" class="py-2.5 px-3 min-w-[240px] w-[30%]" />
                                <x-ui.sortable-th column="area_id" label="エリア" defaultSort="default" class="py-2.5 px-3" />
                                <x-ui.sortable-th column="category" label="区分" defaultSort="default" class="py-2.5 px-3" />
                                <th class="py-2.5 px-3 text-center whitespace-nowrap">日程・形態・配置</th>
                                <th class="py-2.5 px-3">内容 / 割当</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">操作</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($masters as $master)
                                @php
                                    $presenter = $master->presenter();
                                    $payload = $presenter->toModalPayload($edition);
                                    $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
                                    $assignment = $master->gozaBoothAssignment;
                                    $app = $assignment?->gozaApplication;
                                    $boothType = $master->boothTypeEnum();
                                    $focusUrl = $activeBoothSiteMap
                                        ? route('site-maps.editor', [$activeBoothSiteMap, 'focus_master' => $master->id])
                                        : route('site-maps.index', ['festival_edition_id' => $edition->id, 'map_type' => 'booth_facility']);
                                    $placeUrl = $activeBoothSiteMap
                                        ? route('site-maps.editor', [$activeBoothSiteMap, 'place_master' => $master->id])
                                        : route('site-maps.index', ['festival_edition_id' => $edition->id, 'map_type' => 'booth_facility']);
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition master-row" data-group="{{ $master->isFacility() ? 'facility' : 'booth' }}">
                                    <!-- 名称 / 出店者（詳細モーダル起動） -->
                                    <td class="py-2.5 px-3 min-w-[240px]">
                                        <button type="button"
                                            class="btn-view-master font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left inline-flex items-center space-x-1.5"
                                            data-master="{{ $payloadJson }}"
                                            title="クリックして詳細を表示">
                                            <span>{{ $presenter->displayName() }}</span>
                                        </button>
                                    </td>

                                    <!-- エリア -->
                                    <td class="py-2.5 px-3 text-slate-600 whitespace-nowrap text-[11px]">
                                        {{ $master->area?->name ?? '未設定' }}
                                    </td>

                                    <!-- 区分 -->
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded text-[10px] border {{ $presenter->categoryBadgeClasses() }}">
                                            {{ $presenter->categoryIcon() }} {{ $presenter->categoryLabel() }}
                                        </span>
                                    </td>

                                    <!-- 日程・形態・配置 -->
                                    <td class="py-2.5 px-3 whitespace-nowrap text-center">
                                        <div class="inline-flex items-center justify-center gap-1">
                                            <span class="inline-flex items-center justify-center w-7 h-6 rounded border text-xs leading-none {{ $presenter->participationDayBadgeClasses() }}"
                                                title="参加日程: {{ $presenter->participationDayLabel() }}"
                                                aria-label="参加日程: {{ $presenter->participationDayLabel() }}">
                                                <span aria-hidden="true">{{ $presenter->participationDayIcon() }}</span>
                                                <span class="sr-only">{{ $presenter->participationDayLabel() }}</span>
                                            </span>
                                            @if($boothType !== null)
                                                <span class="inline-flex items-center justify-center w-7 h-6 rounded border text-xs leading-none {{ $boothType->badgeClasses() }}"
                                                    title="形態: {{ $boothType->label() }}"
                                                    aria-label="形態: {{ $boothType->label() }}">
                                                    <span aria-hidden="true">{{ $boothType->icon() }}</span>
                                                    <span class="sr-only">{{ $boothType->label() }}</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center justify-center w-7 h-6 text-slate-300" title="形態未設定">—</span>
                                            @endif
                                            @if($master->siteMapPlacements->isNotEmpty())
                                                <a href="{{ $focusUrl }}"
                                                    class="inline-flex items-center justify-center w-7 h-6 rounded text-xs leading-none bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition"
                                                    title="図面配置済（クリックで白地図エディタにフォーカス）"
                                                    aria-label="図面配置済">
                                                    <span aria-hidden="true">🗺️</span>
                                                    <span class="sr-only">図面配置済</span>
                                                </a>
                                            @else
                                                <a href="{{ $placeUrl }}"
                                                    class="inline-flex items-center justify-center w-7 h-6 rounded text-xs leading-none bg-slate-100 text-slate-600 border border-slate-200 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 transition"
                                                    title="未配置（クリックで白地図エディタで配置）"
                                                    aria-label="未配置">
                                                    <span aria-hidden="true">⬜</span>
                                                    <span class="sr-only">未配置</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- 内容 / 割当 -->
                                    <td class="py-2.5 px-3 text-slate-600 text-[11px] max-w-[220px]" title="{{ $master->notes ?: $master->location_description }}">
                                        <div class="truncate">{{ $master->notes ?: ($master->location_description ?: '—') }}</div>
                                        @if($assignment !== null)
                                            <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                                <span class="px-1 py-0.2 rounded text-[9px] font-mono bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $app?->application_code }}</span>
                                                <span class="px-1 py-0.2 rounded text-[9px] bg-slate-100 text-slate-700 border border-slate-200">{{ number_format((float) $assignment->booth_units, 1) }}コマ</span>
                                                @if(($app?->fire_usage_type ?? null) === 'fire')
                                                    <span class="inline-flex items-center justify-center w-5 h-4 rounded text-[10px] leading-none bg-red-50 text-red-700 border border-red-200"
                                                        title="火気使用"
                                                        aria-label="火気使用">
                                                        <span aria-hidden="true">🔥</span>
                                                        <span class="sr-only">火気使用</span>
                                                    </span>
                                                @elseif(($app?->fire_usage_type ?? null) === 'electricity_only')
                                                    <span class="inline-flex items-center justify-center w-5 h-4 rounded text-[10px] leading-none bg-amber-50 text-amber-800 border border-amber-200"
                                                        title="電気のみ使用"
                                                        aria-label="電気のみ使用">
                                                        <span aria-hidden="true">⚡</span>
                                                        <span class="sr-only">電気のみ使用</span>
                                                    </span>
                                                @endif
                                                @if($app?->is_own_storefront)
                                                    <span class="inline-flex items-center justify-center w-5 h-4 rounded text-[10px] leading-none bg-purple-50 text-purple-800 border border-purple-200"
                                                        title="自店前出店"
                                                        aria-label="自店前出店">
                                                        <span aria-hidden="true">🏪</span>
                                                        <span class="sr-only">自店前出店</span>
                                                    </span>
                                                @endif
                                                @if($app?->has_in_store_handwash)
                                                    <span class="inline-flex items-center justify-center w-5 h-4 rounded text-[10px] leading-none bg-emerald-50 text-emerald-800 border border-emerald-200"
                                                        title="店内手洗あり"
                                                        aria-label="店内手洗あり">
                                                        <span aria-hidden="true">🚰</span>
                                                        <span class="sr-only">店内手洗あり</span>
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>

                                    <!-- 操作 -->
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                                        @can('update', $master)
                                            <button type="button"
                                                data-action="open-edit-master-modal"
                                                data-master="{{ $payloadJson }}"
                                                class="inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                title="マスターを編集">
                                                <span>✏️</span>
                                                <span>編集</span>
                                            </button>
                                        @endcan
                                        @can('delete', $master)
                                            <form action="{{ route('booth-facility-masters.destroy', $master) }}" method="POST" class="inline"
                                                data-confirm="「{{ $presenter->displayName() }}」を削除しますか？（会場図面に配置済みの場合は図面からも削除されます）">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                    title="マスターを削除">
                                                    <span>🗑️</span>
                                                    <span>削除</span>
                                                </button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <x-ui.empty-state icon="🗂️" title="該当するブース・設備マスターがありません。" description="検索条件を変更するか、右上の「新規マスター登録」から追加してください。" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($masters->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                        {{ $masters->links() }}
                    </div>
                @endif
            </div>

            <!-- 閲覧専用 詳細モーダル -->
            @include('booth_facility_masters.partials.detail-modal')

            <!-- 新規登録・編集兼用 フォームモーダル -->
            @if(auth()->user()?->can('create', App\Models\BoothFacilityMaster::class) || auth()->user()?->can('update', App\Models\BoothFacilityMaster::class))
                @include('booth_facility_masters.partials.form-modal', [
                    'edition' => $edition,
                    'areas' => $areas,
                    'boothCategories' => $boothCategories,
                    'facilityCategories' => $facilityCategories,
                    'participationDays' => $participationDays,
                    'boothTypes' => $boothTypes,
                    'vendors' => $vendors,
                    'gozaApplications' => $gozaApplications,
                    'equipments' => $equipments,
                ])
            @endif

            <!-- 別開催回次コピー モーダル -->
            @if($otherEditions->isNotEmpty())
                @include('booth_facility_masters.partials.copy-modal', [
                    'edition' => $edition,
                    'otherEditions' => $otherEditions,
                ])
            @endif
        @endif

    </div>

    @vite(['resources/js/booth-facility-masters.js'])
</x-layouts.app>
