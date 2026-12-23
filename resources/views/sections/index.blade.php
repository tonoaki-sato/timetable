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

    <x-section-tabs
        label="人員・組織セクション"
        active="sections"
        :tabs="[
            ['key' => 'staff', 'label' => 'スタッフ名簿', 'icon' => '👷', 'url' => route('staff.index')],
            ['key' => 'organizations', 'label' => '組織管理・組織図', 'icon' => '🏛️', 'url' => route('organizations.index')],
            ['key' => 'sections', 'label' => '担当班マスター', 'icon' => '🏷️', 'url' => route('sections.index')],
        ]" />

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

    <!-- 1. 閲覧専用 詳細モーダル -->
    <x-ui.modal id="modal-section-detail" title="担当班マスター詳細" icon="🏷️" max-width="lg">
        <div class="space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="detail-section-badge" class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold border bg-slate-100 text-slate-800 border-slate-300">
                        <span id="detail-section-badge-icon" class="mr-1.5">📋</span>
                        <span id="detail-section-badge-name">班名</span>
                    </span>
                    <span id="detail-section-type" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border"></span>
                    <span id="detail-section-hq-badge" class="hidden inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white">🏛️ 本部（応援元）</span>
                    <span id="detail-section-status" class="px-2 py-0.5 rounded-full text-[11px] font-bold"></span>
                </div>
                <div class="text-[11px] text-slate-500 font-mono">
                    表示順: <span id="detail-section-order" class="font-bold text-slate-700">-</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
                    <div class="text-[11px] font-bold text-slate-500">テーマカラー</div>
                    <div id="detail-section-color" class="font-bold text-slate-800">-</div>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-1">
                    <div class="text-[11px] font-bold text-slate-500">開催回次体制での利用状況</div>
                    <div class="font-bold text-slate-800">
                        <span id="detail-section-editions-count" class="text-indigo-700">0</span> 開催回次
                        ／
                        <span id="detail-section-tasks-count" class="text-slate-700">0</span> タスク
                    </div>
                </div>
            </div>

            <div id="detail-section-parent-wrap" class="hidden p-3 bg-slate-50 rounded-xl border border-slate-200 text-[11px] text-slate-600">
                🏛️ 統括親班: <span id="detail-section-parent" class="font-bold text-slate-800"></span>
            </div>

            <div id="detail-section-children-wrap" class="hidden p-3 bg-indigo-50/50 rounded-xl border border-indigo-200 space-y-1.5">
                <div class="text-[11px] font-bold text-indigo-800">🗂️ 配下の子班一覧</div>
                <div id="detail-section-children-list" class="flex flex-wrap gap-1.5"></div>
            </div>

            <div class="space-y-1">
                <div class="text-[11px] font-bold text-slate-500">標準役割概要・担当範囲</div>
                <div id="detail-section-description" class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-700 whitespace-pre-wrap leading-relaxed">-</div>
            </div>

            <div class="space-y-1.5">
                <div class="text-[11px] font-bold text-slate-500">担当中のタスクグループ</div>
                <div id="detail-section-task-groups-list" class="flex flex-wrap gap-1.5"></div>
            </div>

            <div class="space-y-1.5">
                <div class="text-[11px] font-bold text-slate-500">編成されている開催回次</div>
                <div id="detail-section-editions-list" class="space-y-1.5"></div>
            </div>
        </div>

        <x-slot:footer>
            <x-ui.button variant="secondary" data-close-target="#modal-section-detail">閉じる</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- 2. 新規登録 / 編集モーダル -->
    <x-ui.modal id="modal-section-form" title="新規担当班マスター登録" icon="🏷️" max-width="xl">
        <div id="section-form-usage-warning" class="hidden mb-4 p-3 bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-xl space-y-1">
            <div class="font-bold flex items-center space-x-1.5">
                <span>⚠️</span>
                <span>この担当班は <span id="section-form-usage-count" class="font-mono">0</span> 件の開催回次体制で使用されています</span>
            </div>
            <p class="text-[11px] text-amber-700 leading-relaxed">
                班名・親子関係・テーマカラー・アイコン・標準役割を変更すると、すべての開催回次の進行表・印刷帳票に即座に反映されます。
            </p>
        </div>

        <div id="section-form-errors" class="hidden mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl space-y-1"></div>

        <form id="section-master-form" action="{{ route('sections.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" id="section-form-method" name="_method" value="POST">

            <!-- 班名 & リアルタイムプレビュー -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                <div>
                    <label for="section-form-name" class="block font-bold text-slate-700 mb-1">
                        担当班名・役割名 <span class="text-red-600">*</span>
                    </label>
                    <input type="text" id="section-form-name" name="name" required maxlength="100"
                        placeholder="例: 本部、ちょうちん、交通規制・警備"
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                    <span class="text-[11px] font-bold text-slate-500">表示プレビュー</span>
                    <span id="section-preview-badge"
                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold border transition-all duration-150 {{ $colorPaletteMap['slate']['badge'] }}">
                        <span id="section-preview-icon" class="mr-1.5">📋</span>
                        <span id="section-preview-name">新しい担当班</span>
                    </span>
                </div>
            </div>

            <!-- 稼働区分選択 -->
            <div>
                <div class="font-bold text-slate-700 mb-1.5">稼働区分 <span class="text-red-600">*</span></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach(\App\Enums\SectionType::cases() as $case)
                        <label class="section-type-card flex items-start space-x-2.5 p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition select-none"
                            data-section-type-value="{{ $case->value }}">
                            <input type="radio" name="section_type" value="{{ $case->value }}"
                                class="section-type-radio mt-0.5 text-indigo-600 focus:ring-indigo-500"
                                {{ $case === \App\Enums\SectionType::FullDay ? 'checked' : '' }}>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 flex items-center space-x-1">
                                    <span>{{ $case->icon() }}</span>
                                    <span>{{ $case->label() }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 leading-snug mt-0.5">{{ $case->description() }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
                <div id="section-form-type-lock-notice" class="hidden mt-2 p-2.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-bold">
                    🔒 配下に子班を持つ親班として使用中のため、「個別時間帯担当」へ変更できません。
                </div>
            </div>

            <!-- 統括親班選択（2階層指揮系統） -->
            <div>
                <label for="section-form-parent-id" class="block font-bold text-slate-700 mb-1">
                    🏛️ 統括親班（指揮系統・任意）
                </label>
                <div id="section-form-parent-select-wrap">
                    <select id="section-form-parent-id" name="parent_section_id"
                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">なし（独立した親班として扱う）</option>
                        @foreach(($parentCandidates ?? collect()) as $candidate)
                            <option value="{{ $candidate->id }}">
                                {{ $candidate->presenter()->iconLabel() }} {{ $candidate->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-500 mt-1">
                        終日担当のトップレベル班のみ親班として指定できます（最大2階層）。
                    </p>
                </div>
                <div id="section-form-parent-locked-wrap" class="hidden p-2.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-bold">
                    🔒 配下に子班があるため、他の親班配下へ変更できません。
                </div>
            </div>

            <!-- テーマカラー選択 -->
            <div>
                <div class="font-bold text-slate-700 mb-1.5">テーマカラー <span class="text-red-600">*</span></div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach($colorOptions as $colorKey => $colorLabel)
                        @php $palette = $colorPaletteMap[$colorKey] ?? $colorPaletteMap['slate']; @endphp
                        <label class="section-color-card relative flex items-center justify-between p-2 rounded-xl border cursor-pointer transition select-none hover:bg-slate-50 border-slate-200 bg-white"
                            data-color-key="{{ $colorKey }}"
                            data-badge-class="{{ $palette['badge'] }}">
                            <div class="flex items-center space-x-2 min-w-0">
                                <input type="radio" name="color" value="{{ $colorKey }}"
                                    class="section-color-radio text-indigo-600 focus:ring-indigo-500"
                                    {{ $colorKey === 'slate' ? 'checked' : '' }}>
                                <span class="w-3 h-3 rounded-full {{ $palette['dot'] }} shrink-0 border border-black/10"></span>
                                <span class="text-[11px] font-bold text-slate-700 truncate">{{ $colorLabel }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- アイコン（絵文字）選択 -->
            <div>
                <label for="section-form-icon" class="block font-bold text-slate-700 mb-1">
                    アイコン絵文字
                </label>
                <div class="flex items-center space-x-2 mb-2">
                    <input type="text" id="section-form-icon" name="icon" maxlength="50" value="📋"
                        class="w-24 px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-sm text-center text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <span class="text-[11px] text-slate-500">下のプリセットからワンクリック、または任意の絵文字を入力できます。</span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($emojiPresets as $emoji)
                        <button type="button"
                            class="btn-emoji-preset px-2 py-1 rounded-lg bg-slate-50 hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-sm transition cursor-pointer"
                            data-emoji="{{ $emoji }}">
                            {{ $emoji }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- 標準役割概要 -->
            <div>
                <label for="section-form-description" class="block font-bold text-slate-700 mb-1">
                    標準役割概要・担当エリア
                </label>
                <textarea id="section-form-description" name="description" rows="3" maxlength="2000"
                    placeholder="全運行日で共通するこの班の基本役割や管轄エリアを入力してください"
                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>

            <!-- 本部フラグ・有効状態 -->
            <div class="pt-1 space-y-2">
                <div>
                    <label class="inline-flex items-center space-x-2 cursor-pointer select-none">
                        <input type="hidden" name="is_headquarters" value="0">
                        <input type="checkbox" id="section-form-is-headquarters" name="is_headquarters" value="1"
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                        <span class="font-bold text-slate-700">🏛️ 本部（他班への応援メンバー供給元）</span>
                    </label>
                </div>
                <div>
                    <label class="inline-flex items-center space-x-2 cursor-pointer select-none">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" id="section-form-is-active" name="is_active" value="1" checked
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                        <span class="font-bold text-slate-700">有効な担当班として新規開催回次の候補に表示する</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                <x-ui.button variant="secondary" data-close-target="#modal-section-form">キャンセル</x-ui.button>
                <x-ui.button type="submit" variant="primary" id="section-form-submit-btn">保存する</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <!-- 3. 削除確認モーダル -->
    <x-ui.modal id="modal-section-delete" title="担当班マスターの削除確認" icon="🗑️" max-width="md">
        <form id="section-delete-form" action="" method="POST" class="space-y-4 text-xs">
            @csrf
            @method('DELETE')
            <p class="text-slate-700 leading-relaxed">
                担当班マスター「<strong id="delete-section-name" class="text-slate-900"></strong>」を削除します。この操作は取り消せません。よろしいですか？
            </p>
            <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                <x-ui.button variant="secondary" data-close-target="#modal-section-delete">キャンセル</x-ui.button>
                <button type="submit"
                    class="inline-flex items-center space-x-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                    <span>🗑️</span>
                    <span>削除する</span>
                </button>
            </div>
        </form>
    </x-ui.modal>
</div>

@vite(['resources/js/sections.js'])
</x-layouts.app>
