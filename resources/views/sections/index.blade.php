<x-layouts.app title="担当班マスター">
<div id="sections-master-app"
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5"
    data-store-url="{{ route('sections.store') }}"
    data-reorder-url="{{ route('sections.reorder') }}"
    data-edition-sections-url-template="{{ route('assignments.index') }}?festival_edition_id=__EDITION_ID__&amp;tab=planning">

    <!-- ページヘッダー -->
    <x-page-header
        title="担当班マスター"
        icon="🏷️"
        description="全運行日で共通利用する担当班・役割の定義を一元管理します。">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">🗂️ マスター管理</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">🏷️ 担当班マスター</span>
        </x-slot:breadcrumbs>

        <x-slot:actions>
            <x-ui.button variant="header-action" :href="route('assignments.index', ['tab' => 'planning'])">
                <span>👥</span>
                <span>人員配置画面へ</span>
            </x-ui.button>
            @can('create', App\Models\Section::class)
                <x-ui.button variant="header-action" id="btn-open-create-section">
                    <span>➕</span>
                    <span>新規マスター登録</span>
                </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-section-tabs label="人員・組織セクション" active="sections" :tabs="\App\Presenters\NavigationPresenter::staffMasterTabs()" />

    <x-ui.validation-errors title="入力内容を確認してください" />

    <div id="section-reorder-feedback" class="hidden px-3 py-2 rounded-xl text-xs font-bold border"></div>

    <!-- 表示フィルターバー -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <span class="font-bold text-slate-600">表示フィルター:</span>
            <button type="button"
                data-filter-section-type="all"
                class="section-type-filter-btn px-3 py-1.5 rounded-lg font-bold border transition cursor-pointer bg-indigo-600 text-white border-indigo-600">
                すべて（{{ $sections->count() }}）
            </button>
            <button type="button"
                data-filter-section-type="{{ \App\Enums\SectionType::FullDay->value }}"
                class="section-type-filter-btn px-3 py-1.5 rounded-lg font-bold border transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-indigo-50">
                🗓️ 終日担当（{{ $fullDaySections->count() }}）
            </button>
            <button type="button"
                data-filter-section-type="{{ \App\Enums\SectionType::TimeSlot->value }}"
                class="section-type-filter-btn px-3 py-1.5 rounded-lg font-bold border transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-amber-50">
                ⏱️ 個別時間帯担当（{{ $timeSlotSections->count() }}）
            </button>
        </div>
        <div class="text-[11px] text-slate-500 font-mono">
            表示中: <span id="sections-visible-count" class="font-bold text-slate-800">{{ $sections->count() }}</span> / {{ $sections->count() }} 件
        </div>
    </div>

    <!-- 担当班マスター一覧テーブルカード -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-sm text-slate-900 flex items-center space-x-2">
                    <span>🏷️</span>
                    <span>登録済み担当班マスター</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-mono font-normal">
                        全 {{ $sections->count() }} 件
                    </span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    班名・役割名をクリックすると詳細や運行日の利用状況を確認できます。ドラッグ操作で標準並び順を変更できます。
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap w-20">順</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">班名・役割名</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">稼働区分</th>
                        <th scope="col" class="px-4 py-2.5">標準役割概要</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-right">操作</th>
                    </tr>
                </thead>
                <tbody id="sections-sortable-body" class="divide-y divide-slate-100 bg-white">
                    @php
                        $sectionIdsInMaster = $sections->pluck('id')->all();
                        $childMasterSections = $sections->filter(fn ($item): bool => $item->parent_section_id !== null && in_array($item->parent_section_id, $sectionIdsInMaster, true));
                        $childrenByMasterParent = [];
                        foreach ($childMasterSections as $cItem) {
                            $childrenByMasterParent[$cItem->parent_section_id][] = $cItem;
                        }
                        $masterParentSeq = 0;
                        $masterChildSeq = [];
                    @endphp
                    @forelse($sections as $section)
                        @php
                            $payload = $section->presenter()->toModalPayload();
                            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
                            $isChildRow = $section->parent_section_id !== null && in_array($section->parent_section_id, $sectionIdsInMaster, true);
                            if (! $isChildRow) {
                                $masterParentSeq++;
                                $orderBadge = (string) $masterParentSeq;
                                $isLastChild = false;
                            } else {
                                $pId = $section->parent_section_id;
                                $masterChildSeq[$pId] = ($masterChildSeq[$pId] ?? 0) + 1;
                                $childIdx = $masterChildSeq[$pId];
                                $isLastChild = $childIdx >= count($childrenByMasterParent[$pId] ?? []);
                                $orderBadge = (string) $childIdx;
                            }
                            $hasChildren = ($payload['children_count'] ?? 0) > 0;
                            $inUse = $hasChildren || ($section->edition_sections_count ?? 0) > 0 || ($section->task_groups_count ?? 0) > 0;
                        @endphp
                        <tr data-section-id="{{ $section->id }}"
                            data-section-type="{{ $section->section_type_enum->value }}"
                            @can('update', App\Models\Section::class) draggable="true" @endcan
                            class="section-master-row transition {{ $isChildRow ? 'bg-slate-50/40 hover:bg-slate-50' : 'hover:bg-slate-50/70' }} {{ !$section->is_active ? 'opacity-75' : '' }}">
                            <!-- 1. 表示順 -->
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <div class="flex items-center space-x-1.5">
                                    @can('update', App\Models\Section::class)
                                        <span class="drag-handle cursor-grab active:cursor-grabbing text-slate-400 hover:text-indigo-600 select-none text-sm" title="ドラッグして並び替え">⋮⋮</span>
                                    @endcan
                                    @if($isChildRow)
                                        <span class="order-number font-mono text-slate-400 pl-1">↳ {{ $orderBadge }}</span>
                                    @else
                                        <span class="order-number font-mono font-bold text-slate-700">{{ $orderBadge }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- 2. 班名・役割名（閲覧専用詳細モーダル起動） -->
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <div class="flex items-center space-x-1.5 {{ $isChildRow ? 'pl-4' : '' }}">
                                    @if($isChildRow)
                                        <span class="text-slate-400 font-mono select-none">{{ $isLastChild ? '└' : '├' }}</span>
                                    @endif
                                    <span class="shrink-0" aria-hidden="true">{{ $section->presenter()->iconLabel() }}</span>
                                    <button type="button"
                                        class="btn-view-section font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                        data-section="{{ $payloadJson }}"
                                        title="クリックして詳細・利用状況を表示">
                                        {{ $section->name }}
                                    </button>
                                    @if($section->is_headquarters)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-600 text-white">
                                            🏛️ 本部
                                        </span>
                                    @endif
                                    @if(!$section->is_active)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                            無効
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- 3. 稼働区分 -->
                            <td class="px-4 py-2.5 whitespace-nowrap text-slate-700 font-medium">
                                <span>{{ $section->presenter()->sectionTypeIcon() }}</span>
                                <span>{{ $section->presenter()->sectionTypeShortLabel() }}</span>
                            </td>

                            <!-- 4. 標準役割概要 -->
                            <td class="px-4 py-2.5 text-slate-600 max-w-md">
                                @if($section->description)
                                    <span class="line-clamp-2" title="{{ $section->description }}">{{ $section->description }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <!-- 5. 操作 -->
                            <td class="px-4 py-2.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center justify-end space-x-1.5">
                                    @can('update', $section)
                                        <button type="button"
                                            class="btn-edit-section inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                            data-section="{{ $payloadJson }}">
                                            <span>✏️</span>
                                            <span>編集</span>
                                        </button>
                                    @endcan

                                    @can('delete', $section)
                                        @if($inUse)
                                            <span class="inline-flex items-center space-x-1 px-2.5 py-1 bg-slate-100 text-slate-400 border border-slate-200 rounded-lg text-xs font-bold cursor-not-allowed select-none"
                                                title="開催回次体制（{{ $section->edition_sections_count ?? 0 }}件）・子班（{{ $payload['children_count'] ?? 0 }}件）・タスクグループ（{{ $section->task_groups_count ?? 0 }}件）で使用中のため削除不可。不要な場合は編集から無効化してください。">
                                                <span>🔒</span>
                                                <span>使用中</span>
                                            </span>
                                        @else
                                            <button type="button"
                                                class="btn-delete-section inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-section="{{ $payloadJson }}">
                                                <span>🗑️</span>
                                                <span>削除</span>
                                            </button>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state
                                    icon="🏷️"
                                    title="担当班マスターがまだ登録されていません"
                                    description="「新規マスター登録」から全運行日で共通利用する担当班を作成してください。" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('sections.partials.detail-modal')
    @include('sections.partials.form-modal')
    @include('sections.partials.delete-modal')
</div>

@vite(['resources/js/sections.js'])
</x-layouts.app>
