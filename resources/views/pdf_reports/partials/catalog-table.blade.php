<!-- カタログ用カテゴリチップ＆検索バー -->
<div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <button type="button"
            data-catalog-category="all"
            class="catalog-category-chip px-2.5 py-1 rounded-full border font-bold transition cursor-pointer bg-indigo-600 text-white border-indigo-600">
            すべて
        </button>
        @foreach($center->groups as $group)
            <button type="button"
                data-catalog-category="{{ $group->category->value }}"
                class="catalog-category-chip px-2.5 py-1 rounded-full border font-bold transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-slate-100">
                {{ $group->category->icon() }} {{ $group->category->shortLabel() }}
            </button>
        @endforeach

        @if($center->canCreateSnapshot)
            <span class="hidden sm:inline-block mx-1 text-slate-300">|</span>
            <button type="button" id="btn-select-all-reports"
                class="px-2 py-1 rounded-lg bg-white border border-slate-300 text-slate-600 hover:bg-slate-100 font-bold transition cursor-pointer">
                ✔ 表示中を全選択
            </button>
            <button type="button" id="btn-clear-all-reports"
                class="px-2 py-1 rounded-lg bg-white border border-slate-300 text-slate-600 hover:bg-slate-100 font-bold transition cursor-pointer">
                ✕ 全解除
            </button>
        @endif
    </div>

    <div class="flex items-center gap-2">
        <input type="text"
            id="catalog-search-input"
            placeholder="帳票名・用途・図面名で検索..."
            aria-label="帳票検索"
            class="w-full sm:w-64 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
        <span class="text-xs text-slate-500 font-mono whitespace-nowrap shrink-0">
            表示 <strong id="catalog-visible-count" class="text-slate-800">{{ $center->totalSelectableItems }}</strong> 件
        </span>
    </div>
</div>

<!-- 帳票一覧テーブル -->
<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                <tr>
                    @if($center->canCreateSnapshot)
                        <th scope="col" class="px-3 py-2.5 w-10 text-center">選択</th>
                    @endif
                    <th scope="col" class="px-3 py-2.5">帳票名 / 用途・対象</th>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap w-40">用紙 / 連動区分</th>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap w-28">対象件数</th>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap w-44">最新確定版</th>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap text-right w-56">操作</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @foreach($center->groups as $group)
                    <tr class="bg-slate-100/70 catalog-group-row" data-category="{{ $group->category->value }}">
                        <td colspan="{{ $center->canCreateSnapshot ? 6 : 5 }}" class="px-3 py-2 font-bold text-slate-700 text-xs">
                            <span class="mr-1">{{ $group->category->icon() }}</span>
                            <span>{{ $group->category->label() }}</span>
                        </td>
                    </tr>

                    @foreach($group->items as $item)
                        @php
                            $hasChildren = $item->children !== [];
                            $searchHaystack = mb_strtolower($item->title.' '.($item->subtitle ?? '').' '.$item->purpose.' '.$item->specSummary);
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition catalog-item-row"
                            data-category="{{ $group->category->value }}"
                            data-selectable="{{ (! $hasChildren && $item->isAvailable) ? '1' : '0' }}"
                            data-search="{{ $searchHaystack }}">
                            @if($center->canCreateSnapshot)
                                <td class="px-3 py-2.5 text-center align-middle">
                                    @if(! $hasChildren && $item->isAvailable)
                                        <input type="checkbox"
                                            class="bulk-report-checkbox w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                            value="{{ $item->selectableKey() }}"
                                            data-report-key="{{ $item->key->value }}"
                                            data-target-id=""
                                            data-report-title="{{ $item->title }}"
                                            aria-label="{{ $item->title }}を一括保存対象に選択">
                                    @endif
                                </td>
                            @endif

                            <td class="px-3 py-2.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button"
                                        class="btn-view-report-detail font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                        data-detail-payload="{{ json_encode($item->toDetailPayload(), JSON_UNESCAPED_UNICODE) }}">
                                        {{ $item->title }}
                                    </button>
                                    @if($item->supportsSensitive)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">個人情報含む</span>
                                    @endif
                                    @if($item->subtitle)
                                        <span class="text-[11px] text-slate-500">{{ $item->subtitle }}</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $item->purpose }}</p>
                            </td>

                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-mono font-bold">{{ $item->paperLabel }}</span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-full border text-[10px] font-bold {{ $item->scope->badgeClasses() }}">{{ $item->scope->label() }}</span>
                                </div>
                            </td>

                            <td class="px-3 py-2.5 whitespace-nowrap font-mono font-bold text-slate-700">
                                {{ $item->countLabel }}
                            </td>

                            <td class="px-3 py-2.5 whitespace-nowrap">
                                @if($hasChildren)
                                    <span class="text-[11px] text-slate-400">下記子行を参照</span>
                                @elseif($item->latestSnapshot)
                                    <div class="flex flex-col">
                                        <span class="text-[11px] font-bold text-slate-800 truncate max-w-[160px]" title="{{ $item->latestSnapshot->version_label }}">
                                            @if($item->latestSnapshot->is_locked) 🔒 @endif{{ $item->latestSnapshot->version_label }}
                                        </span>
                                        <span class="text-[10px] text-slate-500 font-mono">
                                            {{ $item->latestSnapshot->presenter()->createdAtShortLabel() }}（計{{ $item->snapshotCount }}版）
                                        </span>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400">未保存</span>
                                @endif
                            </td>

                            <td class="px-3 py-2.5 whitespace-nowrap text-right">
                                @if($hasChildren)
                                    @if($item->manageUrl)
                                        <a href="{{ $item->manageUrl }}" class="inline-flex items-center space-x-1 px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-xs font-bold transition">
                                            <span>⚙️</span><span>管理画面</span>
                                        </a>
                                    @endif
                                @elseif($item->isAvailable)
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ $item->downloadUrl }}"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 hover:border-indigo-600 rounded-lg text-xs font-bold transition">
                                            <span>⬇️</span><span>PDF</span>
                                        </a>
                                        @if($item->previewUrl)
                                            <a href="{{ $item->previewUrl }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center px-2 py-1 bg-white hover:bg-slate-100 text-slate-600 border border-slate-300 rounded-lg text-xs font-bold transition"
                                                title="プレビューを新しいタブで開く">
                                                👁️
                                            </a>
                                        @endif
                                        @if($center->canCreateSnapshot)
                                            <button type="button"
                                                class="btn-open-create-snapshot inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-report-key="{{ $item->key->value }}"
                                                data-target-id=""
                                                data-report-title="{{ $item->title }}"
                                                data-supports-sensitive="{{ $item->supportsSensitive ? '1' : '0' }}">
                                                <span>💾</span><span>確定保存</span>
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400" title="{{ $item->unavailableReason }}">対象未登録</span>
                                @endif
                            </td>
                        </tr>

                        @foreach($item->children as $child)
                            @php
                                $childSearch = mb_strtolower($item->title.' '.$child->title.' '.($child->subtitle ?? '').' '.$child->purpose);
                            @endphp
                            <tr class="hover:bg-indigo-50/30 transition bg-slate-50/30 catalog-item-row"
                                data-category="{{ $group->category->value }}"
                                data-selectable="{{ $child->isAvailable ? '1' : '0' }}"
                                data-search="{{ $childSearch }}">
                                @if($center->canCreateSnapshot)
                                    <td class="px-3 py-2 text-center align-middle">
                                        <input type="checkbox"
                                            class="bulk-report-checkbox w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                            value="{{ $child->selectableKey() }}"
                                            data-report-key="{{ $child->key->value }}"
                                            data-target-id="{{ $child->targetId }}"
                                            data-report-title="{{ $item->title }}（{{ $child->title }}）"
                                            aria-label="{{ $child->title }}を一括保存対象に選択">
                                    </td>
                                @endif

                                <td class="px-3 py-2 pl-8">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-slate-400 font-mono">└</span>
                                        <button type="button"
                                            class="btn-view-report-detail font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                            data-detail-payload="{{ json_encode($child->toDetailPayload(), JSON_UNESCAPED_UNICODE) }}">
                                            {{ $child->title }}
                                        </button>
                                        @if($child->subtitle)
                                            <span class="text-[11px] text-slate-500">{{ $child->subtitle }}</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-3 py-2 whitespace-nowrap">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-mono font-bold">{{ $child->paperLabel }}</span>
                                </td>

                                <td class="px-3 py-2 whitespace-nowrap font-mono text-slate-600">
                                    {{ $child->countLabel }}
                                </td>

                                <td class="px-3 py-2 whitespace-nowrap">
                                    @if($child->latestSnapshot)
                                        <div class="flex flex-col">
                                            <span class="text-[11px] font-bold text-slate-800 truncate max-w-[160px]" title="{{ $child->latestSnapshot->version_label }}">
                                                @if($child->latestSnapshot->is_locked) 🔒 @endif{{ $child->latestSnapshot->version_label }}
                                            </span>
                                            <span class="text-[10px] text-slate-500 font-mono">
                                                {{ $child->latestSnapshot->presenter()->createdAtShortLabel() }}（計{{ $child->snapshotCount }}版）
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">未保存</span>
                                    @endif
                                </td>

                                <td class="px-3 py-2 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ $child->downloadUrl }}"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 hover:border-indigo-600 rounded-lg text-xs font-bold transition">
                                            <span>⬇️</span><span>PDF</span>
                                        </a>
                                        @if($child->previewUrl)
                                            <a href="{{ $child->previewUrl }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center px-2 py-1 bg-white hover:bg-slate-100 text-slate-600 border border-slate-300 rounded-lg text-xs font-bold transition"
                                                title="プレビューを新しいタブで開く">
                                                👁️
                                            </a>
                                        @endif
                                        @if($center->canCreateSnapshot)
                                            <button type="button"
                                                class="btn-open-create-snapshot inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                data-report-key="{{ $child->key->value }}"
                                                data-target-id="{{ $child->targetId }}"
                                                data-report-title="{{ $item->title }}（{{ $child->title }}）"
                                                data-supports-sensitive="0">
                                                <span>💾</span><span>確定保存</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach

                <tr id="catalog-empty-row" class="hidden">
                    <td colspan="{{ $center->canCreateSnapshot ? 6 : 5 }}" class="px-4 py-8 text-center text-slate-500">
                        条件に一致する帳票が見つかりません。
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
