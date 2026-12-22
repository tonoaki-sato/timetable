<x-layouts.app :title="'担当班編成 - ' . $timetable->name">
<div id="timetable-lanes-app"
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5"
    data-reorder-url="{{ route('timetables.lanes.reorder', $timetable) }}">

    <!-- ページヘッダー -->
    <x-page-header
        title="担当班編成"
        icon="🏷️"
        :description="'「' . $timetable->name . '」の担当班体制・班長・固定スタッフを管理します。'">
        <x-slot:breadcrumbs>
            <a href="{{ route('timetables.index') }}" class="hover:text-indigo-600 transition shrink-0">📅 運行日程管理</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('timetables.show', $timetable) }}" class="hover:text-indigo-600 transition truncate">{{ $timetable->name }}</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">🏷️ 担当班編成</span>
        </x-slot:breadcrumbs>

        <x-slot:badges>
            @if($timetable->target_date)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ $timetable->target_date->format('Y/m/d') }}（{{ $timetable->presenter()->weekdayLabel() }}）
                </span>
            @endif
        </x-slot:badges>

        <x-slot:actions>
            <x-ui.button variant="header-action" :href="route('lanes.index')">
                <span>⚙️</span>
                <span>担当班マスター管理</span>
            </x-ui.button>
            <x-ui.button variant="header-action" :href="route('timetables.lanes.print', $timetable)" target="_blank">
                <span>🖨️</span>
                <span>担当班一覧PDF</span>
            </x-ui.button>
            @can('create', App\Models\TimetableLane::class)
                <x-ui.button variant="header-action" id="btn-open-tlane-add">
                    <span>➕</span>
                    <span>担当班を追加</span>
                </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <!-- 運行日コンテキストバー -->
    <x-timetable-context-bar :timetable="$timetable" active="lanes" />

    <x-ui.validation-errors title="入力内容を確認してください" />

    <div id="tlane-reorder-feedback" class="hidden px-3 py-2 rounded-xl text-xs font-bold border"></div>

    @php
        $laneIdsInView = $timetableLanes->pluck('id')->all();
        $parentCount = $timetableLanes->filter(fn ($item): bool => $item->parent_timetable_lane_id === null || ! in_array($item->parent_timetable_lane_id, $laneIdsInView, true))->count();
        $childLanes = $timetableLanes->filter(fn ($item): bool => $item->parent_timetable_lane_id !== null && in_array($item->parent_timetable_lane_id, $laneIdsInView, true));
        $childCount = $childLanes->count();
        $childFullDayCount = $childLanes->filter(fn ($item): bool => $item->isFullDay())->count();
        $childTimeSlotCount = $childLanes->filter(fn ($item): bool => $item->isTimeSlot())->count();

        $childrenByParent = [];
        foreach ($childLanes as $cItem) {
            $childrenByParent[$cItem->parent_timetable_lane_id][] = $cItem;
        }
        $parentSeq = 0;
        $childSeqByParent = [];
    @endphp

    <!-- 編成サマリーバー -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="font-bold text-slate-800 flex flex-wrap items-center gap-2">
            <span>🗂️ 編成済み体制：</span>
            <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-mono text-indigo-700">
                親班 {{ $parentCount }}班
            </span>
            <span class="text-slate-400">／</span>
            <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-mono text-slate-700">
                子班 {{ $childCount }}件（終日 {{ $childFullDayCount }}件・個別時間帯 {{ $childTimeSlotCount }}件）
            </span>
        </div>
        <div class="text-[11px] text-slate-500">
            親班の「班長」・子班の「主担当」は編集モーダルでいつでも切り替え可能です。
        </div>
    </div>

    <!-- 日別担当班編成テーブルカード -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-sm text-slate-900 flex items-center space-x-2">
                    <span>🏷️</span>
                    <span>{{ $timetable->name }} の編成済み担当班</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-mono font-normal">
                        全 {{ $timetableLanes->count() }} 班
                    </span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    班・役割名をクリックすると当日のメンバー・タスク一覧・現場要請の詳細を確認できます。ドラッグ操作でこの日の並び順を変更できます。
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap w-20">順</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">班・役割名</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">稼働区分</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">班長 / 主担当</th>
                        <th scope="col" class="px-4 py-2.5">役割</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-right">操作</th>
                    </tr>
                </thead>
                <tbody id="timetable-lanes-sortable-body" class="divide-y divide-slate-100 bg-white">
                    @forelse($timetableLanes as $tl)
                        @php
                            $dayTasks = $dayTasksByLaneId[$tl->lane_id] ?? collect();
                            $payload = $tl->presenter()->toModalPayload($dayTasks);
                            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
                            $pendingCount = $tl->laneRequests->where('status', 'pending')->count();
                            $isChildRow = $tl->parent_timetable_lane_id !== null && in_array($tl->parent_timetable_lane_id, $laneIdsInView, true);
                            if (! $isChildRow) {
                                $parentSeq++;
                                $orderBadge = (string) $parentSeq;
                                $isLastChild = false;
                            } else {
                                $pId = $tl->parent_timetable_lane_id;
                                $childSeqByParent[$pId] = ($childSeqByParent[$pId] ?? 0) + 1;
                                $childIdx = $childSeqByParent[$pId];
                                $totalSiblingCount = count($childrenByParent[$pId] ?? []);
                                $isLastChild = $childIdx >= $totalSiblingCount;
                                $orderBadge = (string) $childIdx;
                            }
                            $hasChildren = ($payload['children_count'] ?? 0) > 0;
                        @endphp
                        <tr data-timetable-lane-id="{{ $tl->id }}"
                            data-is-child="{{ $isChildRow ? '1' : '0' }}"
                            @can('update', App\Models\TimetableLane::class) draggable="true" @endcan
                            class="tlane-row transition {{ $isChildRow ? 'bg-slate-50/40 hover:bg-slate-50' : 'hover:bg-slate-50/70' }}">
                            <!-- 1. 順 -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center space-x-1.5">
                                    @can('update', App\Models\TimetableLane::class)
                                        <span class="drag-handle cursor-grab active:cursor-grabbing text-slate-400 hover:text-indigo-600 select-none text-sm" title="ドラッグして並び替え">⋮⋮</span>
                                    @endcan
                                    @if($isChildRow)
                                        <span class="order-number font-mono text-slate-400 pl-1">↳ {{ $orderBadge }}</span>
                                    @else
                                        <span class="order-number font-mono font-bold text-slate-700">{{ $orderBadge }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- 2. 班・役割名（閲覧専用詳細モーダル起動） -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center space-x-2 {{ $isChildRow ? 'pl-4' : '' }}">
                                    @if($isChildRow)
                                        <span class="text-slate-400 font-mono select-none">{{ $isLastChild ? '└' : '├' }}</span>
                                    @endif
                                    <span class="shrink-0">{{ $tl->presenter()->iconLabel() }}</span>
                                    <button type="button"
                                        class="btn-view-tlane font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                        data-tlane="{{ $payloadJson }}"
                                        title="クリックして詳細・タスク・要請を表示">
                                        {{ $tl->name }}
                                    </button>
                                    @if($pendingCount > 0)
                                        <span class="px-1.5 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold">
                                            要請 {{ $pendingCount }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- 3. 稼働区分 -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $tl->presenter()->laneTypeBadgeClasses() }}">
                                    <span>{{ $tl->presenter()->laneTypeIcon() }}</span>
                                    <span>{{ $tl->presenter()->laneTypeShortLabel() }}</span>
                                </span>
                            </td>

                            <!-- 4. 班長 / 主担当 -->
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($tl->leadStaff)
                                    <span class="inline-flex items-center space-x-1 font-bold text-slate-800">
                                        <span>{{ $tl->presenter()->leadRoleIcon() }}</span>
                                        <span>{{ $tl->leadStaff->name }}</span>
                                    </span>
                                @else
                                    <span class="text-slate-400">未設定</span>
                                @endif
                            </td>

                            <!-- 5. 役割（マスター定義の標準役割） -->
                            <td class="px-4 py-3 text-slate-600 max-w-md">
                                @if($tl->description)
                                    <span class="line-clamp-2" title="{{ $tl->description }}">{{ $tl->description }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <!-- 6. 操作 -->
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end space-x-1.5">
                                    @can('update', $tl)
                                        <button type="button"
                                            class="btn-edit-tlane inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                            data-tlane="{{ $payloadJson }}">
                                            <span>✏️</span>
                                            <span>編集</span>
                                        </button>
                                    @endcan

                                    @can('delete', $tl)
                                        @if($hasChildren)
                                            <span class="inline-flex items-center space-x-1 px-2.5 py-1 bg-slate-100 text-slate-400 border border-slate-200 rounded-lg text-xs font-bold cursor-not-allowed select-none"
                                                title="配下に子班が {{ $payload['children_count'] }} 件紐づいているため解除できません。先に子班の親班設定を解除・移動してください。">
                                                <span>🔒</span>
                                                <span>子班あり</span>
                                            </span>
                                        @else
                                            <button type="button"
                                                class="btn-delete-tlane inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-tlane="{{ $payloadJson }}">
                                                <span>🗑️</span>
                                                <span>解除</span>
                                            </button>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state
                                    icon="🏷️"
                                    title="この運行日に編成された担当班がまだありません"
                                    description="「担当班を追加」から担当班マスターを選択して当日の体制を編成してください。" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('timetable_lanes.partials.detail-modal')

    @include('timetable_lanes.partials.add-modal')

    @include('timetable_lanes.partials.edit-modal')

    @include('timetable_lanes.partials.delete-modal')
</div>

@vite(['resources/js/timetable-lanes.js'])
</x-layouts.app>
