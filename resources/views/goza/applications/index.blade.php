@php
    $canReviewApps = auth()->user()?->can('review', App\Models\GozaApplication::class) ?? false;
    $activeEdition = $editions->firstWhere('id', (int) $filter->festivalEditionId);
    $returnQuery = array_filter([
        'festival_edition_id' => $filter->festivalEditionId,
        'source' => $filter->source,
        'member_type' => $filter->memberType,
        'booth_category' => $filter->boothCategory,
        'status' => $filter->status,
        'notification_status' => $filter->notificationStatus,
        'confirmed' => $filter->confirmed,
        'watchlisted' => $filter->watchlistedOnly ? '1' : null,
        'search' => $filter->search,
        'sort' => $filter->sort,
        'direction' => $filter->direction,
        'per_page' => request()->query('per_page'),
        'page' => request()->query('page'),
    ], static fn ($v): bool => $v !== null && $v !== '');
    $baseEditionQuery = array_filter(['festival_edition_id' => $filter->festivalEditionId]);
    $pdfExportQuery = array_diff_key($returnQuery, ['page' => true, 'per_page' => true]);
    $hasNoStatusFilter = empty($filter->status) && empty($filter->notificationStatus) && $filter->confirmed === null;
@endphp
<x-layouts.app title="ござ市 申込台帳・審査・手動登録">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

    <!-- 1. ヘッダー -->
    <x-page-header
        title="ござ市 申込一覧・審査・手動登録"
        icon="📝"
        description="外部Web申込28項目CSV取込データおよび紙・FAX・メール手動登録の一元台帳です（出店料・機材貸出料はいずれも2日分込み）。">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">🎪 ござ市</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">📝 申込一覧・審査</span>
        </x-slot:breadcrumbs>

        @if($activeEdition)
        <x-slot:badges>
            <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-800 border border-orange-200 whitespace-nowrap">
                🗓️ {{ $activeEdition->name }}
            </span>
        </x-slot:badges>
        @endif

        <x-slot:actions>
            <x-ui.button variant="header-action" :href="route('goza.applications.pdf', $pdfExportQuery)" target="_blank">
                <span>🖨️</span>
                <span>申込一覧PDF</span>
            </x-ui.button>
            @can('create', App\Models\GozaApplication::class)
                <x-ui.button variant="header-action" id="btn-open-create-goza-app" data-store-url="{{ route('goza.applications.store') }}">
                    <span>➕</span>
                    <span>手動登録（紙/FAX等）</span>
                </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @php
        $applicationTabs = [
            ['key' => 'applications', 'label' => '申込一覧・審査', 'icon' => '📝', 'url' => route('goza.applications.index', $baseEditionQuery)],
        ];
        if (auth()->user()?->can('import', App\Models\GozaApplication::class)) {
            $applicationTabs[] = ['key' => 'import', 'label' => 'Web申込CSVインポート', 'icon' => '📤', 'url' => route('goza.applications.import', $baseEditionQuery)];
        }
    @endphp
    <x-section-tabs
        label="ござ市申込セクション"
        active="applications"
        :tabs="$applicationTabs" />

    <x-ui.validation-errors title="申込入力内容にエラーがあります。" />

    <!-- 2. KPI クイックフィルタバー -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2.5 text-xs">
        <a href="{{ route('goza.applications.index', $baseEditionQuery) }}"
            class="block bg-white border border-slate-200 rounded-xl p-3 shadow-2xs hover:border-indigo-300 transition {{ $hasNoStatusFilter ? 'ring-2 ring-indigo-500' : '' }}">
            <div class="text-[11px] text-slate-500 font-medium">総申込件数</div>
            <div class="text-lg font-mono font-bold text-slate-900 mt-0.5">{{ number_format($summaryCounts['total'] ?? 0) }} 件</div>
        </a>
        <a href="{{ route('goza.applications.index', [...$baseEditionQuery, 'status' => 'approved']) }}"
            class="block bg-emerald-50/70 border border-emerald-200 rounded-xl p-3 shadow-2xs hover:border-emerald-400 transition {{ $filter->status === 'approved' ? 'ring-2 ring-indigo-500' : '' }}">
            <div class="text-[11px] text-emerald-700 font-bold">出店決定</div>
            <div class="text-lg font-mono font-bold text-emerald-900 mt-0.5">{{ number_format($summaryCounts['approved'] ?? 0) }} 件</div>
        </a>
        <a href="{{ route('goza.applications.index', [...$baseEditionQuery, 'status' => 'received']) }}"
            class="block bg-amber-50/70 border border-amber-200 rounded-xl p-3 shadow-2xs hover:border-amber-400 transition {{ in_array($filter->status, ['received', 'reviewing'], true) ? 'ring-2 ring-indigo-500' : '' }}">
            <div class="text-[11px] text-amber-700 font-bold">受付済 / 審査中</div>
            <div class="text-lg font-mono font-bold text-amber-900 mt-0.5">{{ number_format(($summaryCounts['received'] ?? 0) + ($summaryCounts['reviewing'] ?? 0)) }} 件</div>
        </a>
        <a href="{{ route('goza.applications.index', [...$baseEditionQuery, 'status' => 'waitlisted']) }}"
            class="block bg-sky-50/70 border border-sky-200 rounded-xl p-3 shadow-2xs hover:border-sky-400 transition {{ $filter->status === 'waitlisted' ? 'ring-2 ring-indigo-500' : '' }}">
            <div class="text-[11px] text-sky-700 font-bold">繰上候補</div>
            <div class="text-lg font-mono font-bold text-sky-900 mt-0.5">{{ number_format($summaryCounts['waitlisted'] ?? 0) }} 件</div>
        </a>
        <a href="{{ route('goza.applications.index', [...$baseEditionQuery, 'confirmed' => '0']) }}"
            class="block bg-orange-50/70 border border-orange-200 rounded-xl p-3 shadow-2xs hover:border-orange-400 transition {{ $filter->confirmed === '0' ? 'ring-2 ring-indigo-500' : '' }}">
            <div class="text-[11px] text-orange-700 font-bold">未確認（要チェック）</div>
            <div class="text-lg font-mono font-bold text-orange-900 mt-0.5">{{ number_format($summaryCounts['unconfirmed'] ?? 0) }} 件</div>
        </a>
        <a href="{{ route('goza.applications.index', [...$baseEditionQuery, 'notification_status' => 'pending']) }}"
            class="block bg-red-50/70 border border-red-200 rounded-xl p-3 shadow-2xs hover:border-red-400 transition {{ $filter->notificationStatus === 'pending' ? 'ring-2 ring-indigo-500' : '' }}">
            <div class="text-[11px] text-red-700 font-bold">当落未通知</div>
            <div class="text-lg font-mono font-bold text-red-900 mt-0.5">{{ number_format($summaryCounts['pending_notification'] ?? 0) }} 件</div>
        </a>
    </div>

    <!-- 3. 検索・多軸フィルターバー -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs">
        <form method="GET" action="{{ route('goza.applications.index') }}" class="flex flex-wrap items-center gap-2">
            @if($filter->festivalEditionId)
                <input type="hidden" name="festival_edition_id" value="{{ $filter->festivalEditionId }}">
            @endif

            <select name="source" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700">
                <option value="">経路: すべて</option>
                @foreach(\App\Enums\Goza\GozaApplicationSource::cases() as $src)
                    <option value="{{ $src->value }}" {{ $filter->source === $src->value ? 'selected' : '' }}>{{ $src->shortLabel() }}</option>
                @endforeach
            </select>

            <select name="member_type" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700">
                <option value="">区分: すべて</option>
                @foreach(\App\Enums\Goza\GozaMemberType::cases() as $mType)
                    <option value="{{ $mType->value }}" {{ $filter->memberType === $mType->value ? 'selected' : '' }}>{{ $mType->shortLabel() }}</option>
                @endforeach
            </select>

            <select name="booth_category" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700">
                <option value="">店舗種類: すべて</option>
                @foreach(\App\Enums\Goza\GozaBoothCategory::cases() as $cat)
                    <option value="{{ $cat->value }}" {{ $filter->boothCategory === $cat->value ? 'selected' : '' }}>{{ $cat->shortLabel() }}</option>
                @endforeach
            </select>

            <select name="status" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700">
                <option value="">審査状況: すべて</option>
                @foreach(\App\Enums\Goza\GozaApplicationStatus::cases() as $st)
                    <option value="{{ $st->value }}" {{ $filter->status === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
                @endforeach
            </select>

            <select name="notification_status" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700">
                <option value="">通知: すべて</option>
                @foreach(\App\Enums\Goza\GozaNotificationStatus::cases() as $ns)
                    <option value="{{ $ns->value }}" {{ $filter->notificationStatus === $ns->value ? 'selected' : '' }}>{{ $ns->label() }}</option>
                @endforeach
            </select>

            <select name="confirmed" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-700">
                <option value="">確認: すべて</option>
                <option value="1" {{ $filter->confirmed === '1' ? 'selected' : '' }}>確認済のみ</option>
                <option value="0" {{ $filter->confirmed === '0' ? 'selected' : '' }}>未確認のみ</option>
            </select>

            <input type="text" name="search" value="{{ $filter->search ?? '' }}" placeholder="申込番号・屋号・品目..."
                class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 w-44">

            <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition cursor-pointer">
                絞り込み
            </button>
            <a href="{{ route('goza.applications.index') }}" class="px-2.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-medium transition">
                クリア
            </a>
        </form>
    </div>

    @if($canReviewApps)
        <!-- 3-b. 一括審査・結果通知バー（選択中のみ表示） -->
        <div id="gozaBulkReviewBar" class="hidden bg-indigo-50 border border-indigo-200 rounded-xl p-3 shadow-xs">
            <form id="form-goza-app-bulk-review" method="POST" action="{{ route('goza.applications.bulk-review') }}" class="flex flex-wrap items-center gap-2.5 text-xs">
                @csrf
                @method('PATCH')
                @foreach($returnQuery as $rk => $rv)
                    <input type="hidden" name="return_query[{{ $rk }}]" value="{{ $rv }}">
                @endforeach
                <div id="bulkReviewHiddenIds"></div>

                <div class="font-bold text-indigo-900 flex items-center space-x-1.5">
                    <span>☑️</span>
                    <span>選択中: <span id="bulkReviewSelectedCount" class="font-mono text-sm">0</span>件</span>
                </div>

                <div class="flex flex-wrap items-center gap-2 flex-1">
                    <label class="inline-flex items-center gap-1 bg-white border border-indigo-200 rounded-lg px-2 py-1">
                        <input type="checkbox" id="bulk_apply_status" name="apply_status" value="1" class="rounded border-slate-300 text-indigo-600">
                        <span class="font-bold text-slate-700">審査:</span>
                        <select id="bulk_status_select" name="status" class="bg-transparent text-xs text-slate-800 focus:outline-none">
                            @foreach(\App\Enums\Goza\GozaApplicationStatus::cases() as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="inline-flex items-center gap-1 bg-white border border-indigo-200 rounded-lg px-2 py-1">
                        <input type="checkbox" id="bulk_apply_notification_status" name="apply_notification_status" value="1" class="rounded border-slate-300 text-indigo-600">
                        <span class="font-bold text-slate-700">通知:</span>
                        <select id="bulk_notification_select" name="notification_status" class="bg-transparent text-xs text-slate-800 focus:outline-none">
                            @foreach(\App\Enums\Goza\GozaNotificationStatus::cases() as $ns)
                                <option value="{{ $ns->value }}">{{ $ns->label() }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="inline-flex items-center gap-1 bg-white border border-indigo-200 rounded-lg px-2 py-1">
                        <input type="checkbox" id="bulk_apply_is_confirmed" name="apply_is_confirmed" value="1" class="rounded border-slate-300 text-indigo-600">
                        <span class="font-bold text-slate-700">確認:</span>
                        <select id="bulk_confirmed_select" name="is_confirmed" class="bg-transparent text-xs text-slate-800 focus:outline-none">
                            <option value="1">確認済にする</option>
                            <option value="0">未確認に戻す</option>
                        </select>
                    </label>

                    <label class="inline-flex items-center gap-1 bg-white border border-indigo-200 rounded-lg px-2 py-1">
                        <input type="checkbox" id="bulk_apply_priority_rank" name="apply_priority_rank" value="1" class="rounded border-slate-300 text-indigo-600">
                        <span class="font-bold text-slate-700">優先:</span>
                        <select id="bulk_priority_select" name="priority_rank" class="bg-transparent text-xs text-slate-800 focus:outline-none">
                            <option value="">未設定</option>
                            @foreach([1, 2, 3, 4, 5] as $rank)
                                <option value="{{ $rank }}">{{ $rank }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div class="flex items-center gap-1.5">
                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition cursor-pointer shadow-2xs">
                        一括更新を実行
                    </button>
                    <button type="button" id="btn-clear-bulk-review" class="px-2.5 py-1.5 bg-white hover:bg-slate-100 text-slate-600 border border-slate-300 rounded-lg font-medium transition cursor-pointer">
                        解除
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- 4. 申込一覧テーブル -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        @if($canReviewApps)
                            <th class="px-3 py-2.5 w-8">
                                <input type="checkbox" id="bulkReviewSelectAll" aria-label="すべて選択" class="rounded border-slate-300 text-indigo-600 cursor-pointer">
                            </th>
                        @endif
                        <th class="px-3 py-2.5">申込番号 / 経路</th>
                        <th class="px-3 py-2.5">屋号 / 出店者</th>
                        <th class="px-3 py-2.5">区分 / 衛生・火気</th>
                        <th class="px-3 py-2.5">貸出備品</th>
                        <th class="px-3 py-2.5 text-right">合計金額</th>
                        <th class="px-3 py-2.5">審査 / 通知</th>
                        <th class="px-3 py-2.5 text-right">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($applications as $app)
                        @php
                            $presenter = $app->presenter();
                            $payloadJson = json_encode($presenter->toModalPayload($canViewSensitive), JSON_UNESCAPED_UNICODE);
                            $latestEval = $canViewSensitive ? $presenter->latestVendorEvaluation() : null;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            @if($canReviewApps)
                                <td class="px-3 py-2.5">
                                    <input type="checkbox" value="{{ $app->id }}" aria-label="{{ $app->application_code }} を選択"
                                        class="bulk-review-checkbox rounded border-slate-300 text-indigo-600 cursor-pointer">
                                </td>
                            @endif
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-900">{{ $app->application_code }}</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    {{ $app->source_enum->shortLabel() }}
                                    @if($app->external_csv_id)
                                        <span class="font-mono">(#{{ $app->external_csv_id }})</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="flex flex-wrap items-center gap-1">
                                    <button type="button"
                                        class="btn-view-goza-app font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                        data-application="{{ $payloadJson }}">
                                        {{ $app->vendor?->name ?? '（未紐づけ）' }}
                                    </button>
                                    @if($canViewSensitive && $app->vendor?->is_watchlisted)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-50 text-red-700 border border-red-200">★ 要注意</span>
                                    @endif
                                    @if($canViewSensitive && $latestEval)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $latestEval->grade_enum->badgeClasses() }}">
                                            過去{{ $latestEval->grade_enum->symbol() }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-600 mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $app->member_type_enum->badgeClasses() }}">{{ $app->member_type_enum->shortLabel() }}</span>
                                    @if($app->vendor?->contact_method === 'phone_only')
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">📞 電話のみ</span>
                                    @endif
                                    <span class="truncate max-w-44">{{ $app->items_summary ?: '品目未記載' }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-bold text-slate-800">{{ $presenter->boothSummaryText() }}</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    衛生: {{ ($app->hygieneProfile?->food_hygiene_type_enum ?? \App\Enums\Goza\GozaFoodHygieneType::None)->shortLabel() }} ／ 火気: {{ ($app->hygieneProfile?->fire_usage_type_enum ?? \App\Enums\Goza\GozaFireUsageType::None)->shortLabel() }}
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-slate-700">
                                {{ $presenter->equipmentSummaryText() }}
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap font-mono">
                                <div class="font-bold text-slate-900">{{ number_format($app->total_fee) }} 円</div>
                                @if($app->fee_adjustment !== 0)
                                    <div class="text-[10px] text-amber-700">調整 {{ number_format($app->fee_adjustment) }}円</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="flex flex-col space-y-1">
                                    <div class="flex items-center space-x-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $app->status_enum->badgeClasses() }}">
                                            {{ $app->status_enum->label() }}
                                        </span>
                                        @if($app->priority_rank)
                                            <span class="font-mono text-[10px] font-bold text-indigo-700">優先{{ $app->priority_rank }}</span>
                                        @endif
                                        @if($app->is_confirmed)
                                            <span class="text-[10px] text-emerald-700 font-bold">✓確認済</span>
                                        @endif
                                    </div>
                                    <span class="inline-flex items-center w-fit px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $app->notification_status_enum->badgeClasses() }}">
                                        {{ $app->notification_status_enum->label() }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center space-x-1">
                                    @can('review', $app)
                                        <button type="button"
                                            class="btn-review-goza-app px-2 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-[11px] font-bold cursor-pointer"
                                            data-application="{{ $payloadJson }}">
                                            審査・通知
                                        </button>
                                    @endcan
                                    @can('update', $app)
                                        <button type="button"
                                            class="btn-edit-goza-app px-2 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-[11px] font-bold cursor-pointer"
                                            data-application="{{ $payloadJson }}">
                                            ✏️ 編集
                                        </button>
                                    @endcan
                                    @can('delete', $app)
                                        <form method="POST" action="{{ route('goza.applications.destroy', $app) }}" class="inline"
                                            data-confirm="申込「{{ $app->application_code }}」を削除しますか？">
                                            @csrf
                                            @method('DELETE')
                                            @foreach($returnQuery as $rk => $rv)
                                                <input type="hidden" name="return_query[{{ $rk }}]" value="{{ $rv }}">
                                            @endforeach
                                            <x-ui.button variant="delete" size="xs" type="submit">🗑️</x-ui.button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canReviewApps ? 8 : 7 }}" class="px-4 py-8 text-center text-slate-400">該当する申込がありません。28項目CSV取込または手動登録から登録してください。</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $applications->links() }}
            </div>
        @endif
    </div>

</div>

<!-- 1. 閲覧専用詳細モーダル -->
<div id="modal-goza-app-detail" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="goza-app-detail-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] w-full sm:max-w-2xl rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between shrink-0">
                <h3 id="goza-app-detail-title" class="text-sm font-bold text-slate-800">📝 申込詳細</h3>
                <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <div class="p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                <div class="grid grid-cols-2 gap-3 bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                    <div>
                        <span class="text-slate-400 block text-[11px]">申込番号 / 屋号</span>
                        <span id="detail-goza-code-vendor" class="font-bold text-slate-900 block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">合計請求額（2日分込み）</span>
                        <span id="detail-goza-fee" class="font-mono font-bold text-indigo-700 text-sm block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">連絡先 / 手段</span>
                        <span id="detail-goza-contact" class="font-mono text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">食品衛生 / 火気区分</span>
                        <span id="detail-goza-safety" class="text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[11px]">販売品目・詳細</span>
                        <span id="detail-goza-items" class="text-slate-700 block mt-0.5 whitespace-pre-wrap">—</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[11px]">ご相談メモ</span>
                        <span id="detail-goza-memo" class="text-slate-700 block mt-0.5 whitespace-pre-wrap">—</span>
                    </div>
                </div>
                <div>
                    <h4 class="font-bold text-slate-700 mb-1.5">区分明細・備品</h4>
                    <div id="detail-goza-breakdown" class="space-y-1 text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-3"></div>
                </div>
                <div>
                    <h4 class="font-bold text-slate-700 mb-1.5">出店者の過去評価・相性NG</h4>
                    <div id="detail-goza-vendor-history" class="space-y-1.5 text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-3"></div>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end shrink-0">
                <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">閉じる</x-ui.button>
            </div>
        </div>
    </div>
</div>

@can('create', App\Models\GozaApplication::class)
<!-- 2. 手動登録 / 補完編集モーダル -->
<div id="modal-goza-app-form" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="goza-app-form-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] w-full sm:max-w-3xl rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <form id="form-goza-app-mutation" method="POST" action="{{ route('goza.applications.store') }}" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" id="goza-app-form-method" name="_method" value="POST">
                @foreach($returnQuery as $rk => $rv)
                    <input type="hidden" name="return_query[{{ $rk }}]" value="{{ $rv }}">
                @endforeach

                <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <h3 id="goza-app-form-title" class="text-sm font-bold text-slate-800">📝 ござ市 申込 手動登録（紙/FAX/メール）</h3>
                    <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>

                <div class="p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="app_festival_edition_id" class="block font-bold text-slate-700 mb-1">開催回次 <span class="text-red-500">*</span></label>
                            <select id="app_festival_edition_id" name="festival_edition_id" required class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                @foreach($editions as $ed)
                                    <option value="{{ $ed->id }}" {{ (int) $filter->festivalEditionId === (int) $ed->id ? 'selected' : '' }}>{{ $ed->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="app_member_type" class="block font-bold text-slate-700 mb-1">会員区分 <span class="text-red-500">*</span></label>
                            <select id="app_member_type" name="member_type" required class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                @foreach(\App\Enums\Goza\GozaMemberType::cases() as $mCase)
                                    <option value="{{ $mCase->value }}">{{ $mCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="app_vendor_id" class="block font-bold text-slate-700 mb-1">既存出店者から選択</label>
                            <select id="app_vendor_id" name="vendor_id" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                <option value="">（新規出店者として登録）</option>
                                @foreach($vendors as $v)
                                    <option value="{{ $v->id }}">{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="new-vendor-fields" class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl">
                        <div>
                            <label for="app_new_vendor_name" class="block font-bold text-slate-700 mb-1">新規 屋号・団体名</label>
                            <input type="text" id="app_new_vendor_name" name="new_vendor_name" placeholder="既存未選択時は必須"
                                class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                        </div>
                        <div>
                            <label for="app_new_vendor_contact_person" class="block font-bold text-slate-700 mb-1">出店責任者</label>
                            <input type="text" id="app_new_vendor_contact_person" name="new_vendor_contact_person"
                                class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                        </div>
                        <div>
                            <label for="app_new_vendor_contact" class="block font-bold text-slate-700 mb-1">電話番号</label>
                            <input type="text" id="app_new_vendor_contact" name="new_vendor_contact"
                                class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                        </div>
                    </div>

                    <!-- 出店区分明細 -->
                    <div class="border border-slate-200 rounded-xl p-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800">出店区分・区画数（0.5刻み・複数区分混在可・2日分込み）</span>
                            <button type="button" id="btn-add-app-line" class="px-2 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded text-[11px] font-bold cursor-pointer">
                                ＋ 区分行を追加
                            </button>
                        </div>
                        <div id="app-lines-container" class="space-y-2"
                            data-categories="{{ json_encode(\App\Enums\Goza\GozaBoothCategory::options(), JSON_UNESCAPED_UNICODE) }}">
                            <div class="app-line-row grid grid-cols-12 gap-2 items-center">
                                <div class="col-span-7">
                                    <select name="lines[0][booth_category]" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                        @foreach(\App\Enums\Goza\GozaBoothCategory::cases() as $cat)
                                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-span-3">
                                    <input type="number" name="lines[0][booth_units]" value="1.0" step="0.5" min="0.5" max="20" required
                                        class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-mono">
                                </div>
                                <div class="col-span-2 text-right text-slate-400 text-[11px]">区画</div>
                            </div>
                        </div>
                    </div>

                    <!-- 貸出備品 -->
                    <div class="border border-slate-200 rounded-xl p-3 space-y-2">
                        <div class="font-bold text-slate-800">貸出希望備品（2日間込み単価・パイプテント用三方幕除外）</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach($rentalItems as $idx => $item)
                                <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
                                    <div class="min-w-0 pr-2">
                                        <div class="font-bold text-slate-800 truncate">{{ $item->name }}</div>
                                        <div class="text-[10px] text-slate-500">{{ number_format($item->unit_price) }}円 / {{ $item->unit_label }}（1{{ $item->unit_label }}=実数{{ $item->unit_pack_size }}）</div>
                                        @if($item->bundledRentalItem)
                                            <div class="text-[10px] text-indigo-700 font-medium">※現地調理は{{ $item->bundledRentalItem->name }}同数セット込(0円)</div>
                                        @endif
                                    </div>
                                    <input type="hidden" name="equipments[{{ $idx }}][goza_item_id]" value="{{ $item->id }}">
                                    <input type="number"
                                        name="equipments[{{ $idx }}][requested_qty]"
                                        data-rental-item-id="{{ $item->id }}"
                                        data-bundled-rental-item-id="{{ $item->bundled_item_id ?? '' }}"
                                        value="0" min="0" max="100"
                                        class="app-equip-qty w-16 px-2 py-1 bg-white border border-slate-300 rounded text-xs font-mono text-right">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- 衛生・火気・販売品目 -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="app_food_hygiene_type" class="block font-bold text-slate-700 mb-1">食品衛生区分</label>
                            <select id="app_food_hygiene_type" name="food_hygiene_type" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                @foreach(\App\Enums\Goza\GozaFoodHygieneType::cases() as $fCase)
                                    <option value="{{ $fCase->value }}">{{ $fCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="app_fire_usage_type" class="block font-bold text-slate-700 mb-1">火気使用区分</label>
                            <select id="app_fire_usage_type" name="fire_usage_type" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                @foreach(\App\Enums\Goza\GozaFireUsageType::cases() as $fireCase)
                                    <option value="{{ $fireCase->value }}">{{ $fireCase->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="app_items_summary" class="block font-bold text-slate-700 mb-1">販売品目</label>
                            <input type="text" id="app_items_summary" name="items_summary" maxlength="255"
                                class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                        </div>
                        <div>
                            <label for="app_heating_equipment_details" class="block font-bold text-slate-700 mb-1">加熱機器・熱量・台数・燃料</label>
                            <input type="text" id="app_heating_equipment_details" name="heating_equipment_details" maxlength="1000"
                                class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="app_food_manager_name" class="block font-bold text-slate-700 mb-1">食品取扱責任者</label>
                            <input type="text" id="app_food_manager_name" name="food_manager_name" maxlength="255"
                                class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                        </div>
                        <div>
                            <label for="app_food_manager_phone" class="block font-bold text-slate-700 mb-1">食品取扱当日連絡先</label>
                            <input type="text" id="app_food_manager_phone" name="food_manager_phone" maxlength="50"
                                class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3 bg-slate-50 border border-slate-200 rounded-xl p-3">
                        <label class="inline-flex items-center space-x-1.5 cursor-pointer">
                            <input type="checkbox" id="app_has_in_store_handwash" name="has_in_store_handwash" value="1" class="rounded border-slate-300 text-indigo-600">
                            <span class="font-medium text-slate-700">沿道自店舗内の手洗い対応可</span>
                        </label>
                        <label class="inline-flex items-center space-x-1.5 cursor-pointer">
                            <input type="checkbox" id="app_is_own_storefront" name="is_own_storefront" value="1" class="rounded border-slate-300 text-indigo-600">
                            <span class="font-medium text-slate-700">自店舗前出店</span>
                        </label>
                        <label class="inline-flex items-center space-x-1.5 cursor-pointer">
                            <input type="checkbox" id="app_brings_own_screen" name="brings_own_screen" value="1" class="rounded border-slate-300 text-indigo-600">
                            <span class="font-medium text-slate-700">三方幕自前持込</span>
                        </label>
                        <label class="inline-flex items-center space-x-1.5 cursor-pointer">
                            <input type="checkbox" id="app_agreed_rules" name="agreed_rules" value="1" checked class="rounded border-slate-300 text-indigo-600">
                            <span class="font-medium text-slate-700">規則19項目同意済</span>
                        </label>
                        <label class="inline-flex items-center space-x-1.5 cursor-pointer">
                            <input type="checkbox" id="app_is_confirmed" name="is_confirmed" value="1" class="rounded border-slate-300 text-emerald-600">
                            <span class="font-bold text-emerald-700">確認済み</span>
                        </label>
                    </div>

                    @can('adjustFee', App\Models\GozaApplication::class)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 bg-amber-50/70 border border-amber-200 rounded-xl">
                            <div>
                                <label for="app_fee_adjustment" class="block font-bold text-amber-800 mb-1">特例個別調整額（円）</label>
                                <input type="number" id="app_fee_adjustment" name="fee_adjustment" value="0"
                                    class="w-full px-2.5 py-1.5 bg-white border border-amber-300 rounded-lg text-xs font-mono">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="app_adjustment_reason" class="block font-bold text-amber-800 mb-1">調整理由（0円以外時は必須）</label>
                                <input type="text" id="app_adjustment_reason" name="adjustment_reason" maxlength="255" placeholder="例: 商店街協賛枠減免"
                                    class="w-full px-2.5 py-1.5 bg-white border border-amber-300 rounded-lg text-xs">
                            </div>
                        </div>
                    @endcan

                    <div>
                        <label for="app_consultation_memo" class="block font-bold text-slate-700 mb-1">ご相談メモ・配置希望</label>
                        <textarea id="app_consultation_memo" name="consultation_memo" rows="2" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs"></textarea>
                    </div>
                </div>

                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2 shrink-0">
                    <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit" id="goza-app-form-submit-btn">申込を登録する</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. 審査・優先ランク・通知モーダル -->
<div id="modal-goza-app-review" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="goza-app-review-title">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full sm:max-w-lg rounded-2xl bg-white shadow-xl border border-slate-200 overflow-hidden">
            <form id="form-goza-app-review" method="POST" action="">
                @csrf
                @method('PATCH')
                @foreach($returnQuery as $rk => $rv)
                    <input type="hidden" name="return_query[{{ $rk }}]" value="{{ $rv }}">
                @endforeach
                <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                    <h3 id="goza-app-review-title" class="text-sm font-bold text-slate-800">⚖️ 審査・優先ランク・結果通知管理</h3>
                    <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>
                <div class="p-5 space-y-3.5 text-xs">
                    <div id="review-vendor-warning" class="hidden p-2.5 bg-red-50 border border-red-200 rounded-lg text-red-800 font-bold"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="review_priority_rank" class="block font-bold text-slate-700 mb-1">優先ランク（1:最優先〜5）</label>
                            <select id="review_priority_rank" name="priority_rank" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                <option value="">未設定</option>
                                @foreach([1, 2, 3, 4, 5] as $rank)
                                    <option value="{{ $rank }}">{{ $rank }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="review_status" class="block font-bold text-slate-700 mb-1">審査・当落ステータス</label>
                            <select id="review_status" name="status" required class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                @foreach(\App\Enums\Goza\GozaApplicationStatus::cases() as $st)
                                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="review_notification_status" class="block font-bold text-slate-700 mb-1">結果通知状況</label>
                        <select id="review_notification_status" name="notification_status" required class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                            @foreach(\App\Enums\Goza\GozaNotificationStatus::cases() as $ns)
                                <option value="{{ $ns->value }}">{{ $ns->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="inline-flex items-center space-x-2 cursor-pointer">
                            <input type="checkbox" id="review_is_confirmed" name="is_confirmed" value="1" class="rounded border-slate-300 text-emerald-600">
                            <span class="font-bold text-slate-700">管理側 確認済み（不備確認完了）</span>
                        </label>
                    </div>
                    <div>
                        <label for="review_consultation_memo" class="block font-bold text-slate-700 mb-1">確認・審査メモ</label>
                        <textarea id="review_consultation_memo" name="consultation_memo" rows="2" class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs"></textarea>
                    </div>
                </div>
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
                    <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit">審査結果を保存</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@vite(['resources/js/goza-applications.js'])
</x-layouts.app>
