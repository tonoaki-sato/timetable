<x-layouts.app :title="$edition ? '担当班体制 - ' . $edition->name : '担当班体制'">
<div id="edition-sections-app"
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

    @if(!$edition)
        <x-page-header
            title="担当班体制"
            icon="🏷️"
            description="開催回次ごとの担当班体制・班長・固定スタッフを管理します。" />
        <x-ui.empty-state
            icon="🗓️"
            title="開催回次がまだ登録されていません"
            description="まず「開催回次管理」から対象の開催回次を登録してください。" />
    @else
    <!-- ページヘッダー -->
    <x-page-header
        title="担当班体制"
        icon="🏷️"
        :description="'「' . $edition->name . '」の担当班体制・班長・固定スタッフを管理します（全日程共通）。'">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">⏱️ 運行・人員</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">🏷️ {{ $edition->name }} 担当班体制</span>
        </x-slot:breadcrumbs>

        <x-slot:badges>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                {{ $edition->year }}年
            </span>
        </x-slot:badges>

        <x-slot:actions>
            <x-ui.button variant="header-action" :href="route('sections.index')">
                <span>⚙️</span>
                <span>担当班マスター管理</span>
            </x-ui.button>
            <x-ui.button variant="header-action" :href="route('assignments.index', ['festival_edition_id' => $edition->id])">
                <span>👥</span>
                <span>班別配置・応援へ</span>
            </x-ui.button>
            <x-ui.button variant="header-action" :href="route('edition-sections.print', ['festival_edition_id' => $edition->id])" target="_blank">
                <span>🖨️</span>
                <span>担当班体制PDF</span>
            </x-ui.button>
            @can('create', App\Models\EditionSection::class)
                @if($copySourceEditions->isNotEmpty())
                    <x-ui.button variant="header-action" id="btn-open-esection-copy">
                        <span>📋</span>
                        <span>過去回次からコピー</span>
                    </x-ui.button>
                @endif
                <x-ui.button variant="header-action" id="btn-open-esection-add">
                    <span>➕</span>
                    <span>担当班を追加</span>
                </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-ui.validation-errors title="入力内容を確認してください" />

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    @php
        $editionSectionBySectionId = $editionSections->keyBy('section_id');
        $sectionIdsInView = $editionSections->pluck('section_id')->map(static fn ($id): int => (int) $id)->all();
        $parentCount = $editionSections->filter(static fn ($item): bool => $item->section?->parent_section_id === null || ! in_array((int) $item->section->parent_section_id, $sectionIdsInView, true))->count();
        $childSections = $editionSections->filter(static fn ($item): bool => $item->section?->parent_section_id !== null && in_array((int) $item->section->parent_section_id, $sectionIdsInView, true));
        $childCount = $childSections->count();
        $childFullDayCount = $childSections->filter(static fn ($item): bool => $item->isFullDay())->count();
        $childTimeSlotCount = $childSections->filter(static fn ($item): bool => $item->isTimeSlot())->count();

        $childrenByParentSectionId = [];
        foreach ($childSections as $cItem) {
            $childrenByParentSectionId[(int) $cItem->section->parent_section_id][] = $cItem;
        }
        $parentSeq = 0;
        $childSeqByParent = [];
    @endphp

    <!-- 体制サマリーバー -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="font-bold text-slate-800 flex flex-wrap items-center gap-2">
            <span>🗂️ {{ $edition->name }} の体制：</span>
            <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-mono text-indigo-700">
                親班 {{ $parentCount }}班
            </span>
            <span class="text-slate-400">／</span>
            <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-mono text-slate-700">
                子班 {{ $childCount }}件（終日 {{ $childFullDayCount }}件・個別時間帯 {{ $childTimeSlotCount }}件）
            </span>
        </div>
        <div class="text-[11px] text-slate-500">
            親子階層と標準表示順は「担当班マスター」で一元管理されます。
        </div>
    </div>

    <!-- 開催回次別担当班体制テーブルカード -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-sm text-slate-900 flex items-center space-x-2">
                    <span>🏷️</span>
                    <span>{{ $edition->name }} の担当班体制</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-mono font-normal">
                        全 {{ $editionSections->count() }} 班
                    </span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    班・役割名をクリックすると詳細・固定メンバー・関連タスクグループを確認できます。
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
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">固定配置</th>
                        <th scope="col" class="px-4 py-2.5">役割</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-right">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($editionSections as $el)
                        @php
                            $sectionId = (int) $el->section_id;
                            $parentMasterId = $el->section?->parent_section_id;
                            $isChildRow = $parentMasterId !== null && in_array((int) $parentMasterId, $sectionIdsInView, true);
                            $parentEl = $isChildRow ? $editionSectionBySectionId->get((int) $parentMasterId) : null;
                            $childEls = collect($childrenByParentSectionId[$sectionId] ?? []);
                            $payload = $el->presenter()->toModalPayload($childEls, $parentEl);
                            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
                            if (! $isChildRow) {
                                $parentSeq++;
                                $orderBadge = (string) $parentSeq;
                                $isLastChild = false;
                            } else {
                                $pId = (int) $parentMasterId;
                                $childSeqByParent[$pId] = ($childSeqByParent[$pId] ?? 0) + 1;
                                $childIdx = $childSeqByParent[$pId];
                                $totalSiblingCount = count($childrenByParentSectionId[$pId] ?? []);
                                $isLastChild = $childIdx >= $totalSiblingCount;
                                $orderBadge = (string) $childIdx;
                            }
                        @endphp
                        <tr class="transition {{ $isChildRow ? 'bg-slate-50/40 hover:bg-slate-50' : 'hover:bg-slate-50/70' }}">
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($isChildRow)
                                    <span class="font-mono text-slate-400 pl-1">↳ {{ $orderBadge }}</span>
                                @else
                                    <span class="font-mono font-bold text-slate-700">{{ $orderBadge }}</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center space-x-2 {{ $isChildRow ? 'pl-4' : '' }}">
                                    @if($isChildRow)
                                        <span class="text-slate-400 font-mono select-none">{{ $isLastChild ? '└' : '├' }}</span>
                                    @endif
                                    <span class="shrink-0">{{ $el->presenter()->iconLabel() }}</span>
                                    <button type="button"
                                        class="btn-view-esection font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                        data-esection="{{ $payloadJson }}"
                                        title="クリックして詳細を表示">
                                        {{ $el->name }}
                                    </button>
                                    @if($el->isHeadquarters())
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-bold">
                                            本部
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $el->presenter()->sectionTypeBadgeClasses() }}">
                                    <span>{{ $el->presenter()->sectionTypeIcon() }}</span>
                                    <span>{{ $el->presenter()->sectionTypeShortLabel() }}</span>
                                </span>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($el->leadStaff)
                                    <span class="inline-flex items-center space-x-1 font-bold text-slate-800">
                                        <span>{{ $el->presenter()->leadRoleIcon() }}</span>
                                        <span>{{ $el->leadStaff->name }}</span>
                                    </span>
                                @else
                                    <span class="text-slate-400">未設定</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap font-mono text-slate-700">
                                {{ $el->staffAssignments->count() }}名
                            </td>

                            <td class="px-4 py-3 text-slate-600 max-w-md">
                                @if($el->description)
                                    <span class="line-clamp-2" title="{{ $el->description }}">{{ $el->description }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end space-x-1.5">
                                    @can('update', $el)
                                        <button type="button"
                                            class="btn-edit-esection inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                            data-esection="{{ $payloadJson }}">
                                            <span>✏️</span>
                                            <span>編集</span>
                                        </button>
                                    @endcan

                                    @can('delete', $el)
                                        <button type="button"
                                            class="btn-delete-esection inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                            data-esection="{{ $payloadJson }}">
                                            <span>🗑️</span>
                                            <span>解除</span>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-ui.empty-state
                                    icon="🏷️"
                                    title="この開催回次の担当班体制がまだ登録されていません"
                                    description="「担当班を追加」または「過去回次からコピー」から体制を作成してください。" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('edition_sections.partials.detail-modal')
    @include('edition_sections.partials.add-modal')
    @include('edition_sections.partials.edit-modal')
    @include('edition_sections.partials.copy-modal')
    @include('edition_sections.partials.delete-modal')
    @endif
</div>

@vite(['resources/js/edition-sections.js'])
</x-layouts.app>
