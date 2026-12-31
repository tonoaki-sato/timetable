@php
    use App\Enums\StaffAttribute;
    use App\Support\StaffNameNormalizer;

    $activeAttribute = $staffAttribute ?: 'all';
    $activeStatus = ($status === '1' || $status === '0') ? $status : 'all';
    $activeSort = in_array($sort, ['name', 'kana', 'affiliation', 'staff_attribute'], true) ? $sort : 'name';
    $activeDirection = $direction === 'desc' ? 'desc' : 'asc';
    $totalStaffCount = $staffMembers->count();
@endphp

<x-layouts.app title="現場スタッフ・ボランティア管理">
<div id="staff-management-app"
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5"
    data-store-url="{{ route('staff.store') }}"
    data-initial-search="{{ $search ?? '' }}"
    data-initial-attribute="{{ $activeAttribute }}"
    data-initial-status="{{ $activeStatus }}"
    data-initial-sort="{{ $activeSort }}"
    data-initial-direction="{{ $activeDirection }}">

    <!-- ヘッダー -->
    <x-page-header
        title="現場スタッフ・ボランティア管理"
        icon="👷"
        description="現場スタッフ・ボランティアの台帳と名札QR・担当属性を管理します。">
        <x-slot:breadcrumbs>
            <span class="text-slate-800 font-bold shrink-0">スタッフ管理</span>
        </x-slot:breadcrumbs>
        <x-slot:badges>
            <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0">
                登録 <span id="staff-header-total-count">{{ $totalStaffCount }}</span> 名
            </span>
        </x-slot:badges>
        <x-slot:actions>
            <!-- スタッフ一覧PDFダウンロード -->
            <x-ui.button variant="header-action"
                id="btn-download-staff-pdf"
                :href="route('staff.pdf', request()->only(['search', 'status', 'staff_attribute']))"
                data-base-pdf-url="{{ route('staff.pdf') }}"
                title="現在の検索・絞り込み条件でスタッフ一覧をA4縦PDFダウンロード">
                <span>📄</span>
                <span>スタッフ一覧PDF</span>
            </x-ui.button>

            @can('viewToken', App\Models\Staff::class)
            <!-- 名札一括PDFダウンロード -->
            <x-ui.button variant="header-action" :href="route('staff.print-cards')" title="全スタッフの名札カードをA4面付けPDFでダウンロード">
                <span>📄</span>
                <span>名札PDF</span>
            </x-ui.button>
            @endcan

            <!-- CSVエクスポート -->
            <x-ui.button variant="header-action" :href="route('staff.export-csv')">
                <span>📥</span>
                <span>CSV出力</span>
            </x-ui.button>

            <!-- 登録案内文コピーボタン -->
            <x-ui.button variant="header-action" id="copyInviteBtn" data-join-url="{{ route('staff.join') }}">
                <span>📋</span>
                <span>登録案内文コピー</span>
            </x-ui.button>

            @can('create', App\Models\Staff::class)
            <x-ui.button variant="header-action" id="btn-open-create-staff">
                <span>➕</span>
                <span>新規スタッフ登録</span>
            </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-section-tabs label="人員・組織セクション" active="staff" :tabs="\App\Presenters\NavigationPresenter::staffMasterTabs()" />

    <x-ui.validation-errors title="入力内容を確認してください" />

    @if(isset($selfRegistrationSetting) && isset($selfRegistrationStatus))
    <!-- Webセルフ登録受付管理バー -->
    <div class="bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 shadow-2xs flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <span class="font-bold text-slate-800 flex items-center space-x-1.5">
                <span>🌐</span>
                <span>Webセルフ登録受付</span>
            </span>
            @if($selfRegistrationStatus['status'] === 'open')
                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>受付中</span>
                </span>
                @if($selfRegistrationSetting->closed_at === null)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">⚠ 終了日時未設定</span>
                @endif
            @elseif($selfRegistrationStatus['status'] === 'upcoming')
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">受付前(予約)</span>
            @elseif($selfRegistrationStatus['status'] === 'closed')
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">受付終了</span>
            @else
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">停止中(手動)</span>
            @endif
            @if(!empty($selfRegistrationStatus['periodText']))
                <span class="text-[11px] text-slate-500 font-mono">{{ $selfRegistrationStatus['periodText'] }}</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $canQuickResumeSelfRegistration = $selfRegistrationSetting->closed_at !== null
                    && $selfRegistrationSetting->closed_at->isFuture();
            @endphp
            @if($selfRegistrationSetting->is_enabled && $selfRegistrationStatus['status'] !== 'closed')
                <form action="{{ route('feature-settings.toggle', 'staff_self_registration') }}" method="POST" class="inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg text-[11px] font-bold transition cursor-pointer">
                        ⏹️ {{ $selfRegistrationStatus['status'] === 'upcoming' ? '受付予約を停止' : '即時停止' }}
                    </button>
                </form>
            @elseif(! $selfRegistrationSetting->is_enabled && $canQuickResumeSelfRegistration)
                <form action="{{ route('feature-settings.toggle', 'staff_self_registration') }}" method="POST" class="inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-[11px] font-bold transition cursor-pointer">
                        ▶️ 即時再開
                    </button>
                </form>
            @elseif(! $selfRegistrationSetting->is_enabled)
                <button type="button" data-toggle-target="#registrationSettingModal"
                    class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-[11px] font-bold transition cursor-pointer">
                    📅 受付期間を設定して開始
                </button>
            @endif
            <button type="button" data-toggle-target="#registrationSettingModal"
                class="px-2.5 py-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-[11px] font-bold transition cursor-pointer">
                {{ $selfRegistrationStatus['status'] === 'closed' ? '📅 受付期間を再設定' : '⚙️ 受付設定' }}
            </button>
            <a href="{{ route('staff.join') }}" target="_blank"
                class="px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-[11px] font-bold transition">
                🌐 公開フォーム ↗
            </a>
        </div>
    </div>
    @endif

    <!-- 非同期検索・トグル絞り込みバー -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-2.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <!-- フリーワード検索（即時絞り込み） -->
            <div class="relative flex-1 max-w-md">
                <label for="staff-filter-search" class="sr-only">フリーワード検索</label>
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none">🔍</span>
                <input type="search"
                    id="staff-filter-search"
                    value="{{ $search ?? '' }}"
                    placeholder="氏名・フリガナ・所属で絞り込み..."
                    class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <!-- 表示件数インジケータ -->
            <div class="text-[11px] text-slate-500 font-mono shrink-0">
                表示中: <span id="staff-visible-count" class="font-bold text-slate-800">{{ $totalStaffCount }}</span> / 全 <span id="staff-total-count">{{ $totalStaffCount }}</span> 名
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs pt-1 border-t border-slate-200/70">
            <!-- 属性トグル切り替え -->
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="属性で絞り込み">
                <span class="text-[11px] font-bold text-slate-600 mr-0.5">属性:</span>
                <button type="button"
                    data-filter-attribute="all"
                    aria-pressed="{{ $activeAttribute === 'all' ? 'true' : 'false' }}"
                    class="staff-attribute-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeAttribute === 'all' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                    すべて（{{ $attributeCounts['all'] ?? 0 }}）
                </button>
                @foreach($staffAttributeFilterOptions as $attrValue => $attrLabel)
                    @php
                        $isAttrActive = $activeAttribute === $attrValue;
                    @endphp
                    <button type="button"
                        data-filter-attribute="{{ $attrValue }}"
                        aria-pressed="{{ $isAttrActive ? 'true' : 'false' }}"
                        class="staff-attribute-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $isAttrActive ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                        {{ $attrLabel }}（{{ $attributeCounts[$attrValue] ?? 0 }}）
                    </button>
                @endforeach
            </div>

            <!-- 稼働状態トグル切り替え -->
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="稼働状態で絞り込み">
                <span class="text-[11px] font-bold text-slate-600 mr-0.5">稼働状態:</span>
                <button type="button"
                    data-filter-status="all"
                    aria-pressed="{{ $activeStatus === 'all' ? 'true' : 'false' }}"
                    class="staff-status-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeStatus === 'all' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                    すべて（{{ $statusCounts['all'] ?? 0 }}）
                </button>
                <button type="button"
                    data-filter-status="1"
                    aria-pressed="{{ $activeStatus === '1' ? 'true' : 'false' }}"
                    class="staff-status-filter-btn inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeStatus === '1' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-emerald-50' }}">
                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                    <span>稼働可能（{{ $statusCounts['1'] ?? 0 }}）</span>
                </button>
                <button type="button"
                    data-filter-status="0"
                    aria-pressed="{{ $activeStatus === '0' ? 'true' : 'false' }}"
                    class="staff-status-filter-btn inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeStatus === '0' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100' }}">
                    <span class="inline-block w-2 h-2 rounded-full bg-slate-400 shrink-0" aria-hidden="true"></span>
                    <span>停止中（{{ $statusCounts['0'] ?? 0 }}）</span>
                </button>
            </div>
        </div>
    </div>

    <!-- スタッフ一覧テーブル（全件表示） -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold select-none">
                    <tr>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'name' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="staff-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="name">
                                <span>氏名</span>
                                <span class="staff-sort-indicator text-[10px] leading-none {{ $activeSort === 'name' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'name' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'kana' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="staff-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="kana">
                                <span>フリガナ</span>
                                <span class="staff-sort-indicator text-[10px] leading-none {{ $activeSort === 'kana' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'kana' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'affiliation' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="staff-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="affiliation">
                                <span>所属団体・地域会等</span>
                                <span class="staff-sort-indicator text-[10px] leading-none {{ $activeSort === 'affiliation' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'affiliation' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'staff_attribute' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="staff-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="staff_attribute">
                                <span>属性</span>
                                <span class="staff-sort-indicator text-[10px] leading-none {{ $activeSort === 'staff_attribute' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'staff_attribute' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 text-right whitespace-nowrap">操作</th>
                    </tr>
                </thead>
                <tbody id="staff-table-body" class="divide-y divide-slate-100">
                    @forelse($staffMembers as $staff)
                    @php
                        $presenter = $staff->presenter();
                        $canUpdate = auth()->user()?->can('update', $staff) ?? false;
                        $canDelete = auth()->user()?->can('delete', $staff) ?? false;
                        $canViewToken = auth()->user()?->can('viewToken', $staff) ?? false;
                        $payloadJson = json_encode($presenter->toModalPayload($canUpdate, $canDelete, $canViewToken), JSON_UNESCAPED_UNICODE);
                        $rawSearchText = implode(' ', array_filter([
                            $staff->name,
                            $staff->kana,
                            $staff->affiliation,
                        ]));
                        $normalizedSearchKey = implode(' ', array_filter([
                            StaffNameNormalizer::comparisonKey($staff->name),
                            StaffNameNormalizer::comparisonKey($staff->kana),
                            StaffNameNormalizer::comparisonKey($staff->affiliation),
                        ]));
                    @endphp
                    <tr class="staff-row hover:bg-slate-50/50 transition {{ !$staff->is_active ? 'bg-slate-50/60 opacity-75' : '' }}"
                        data-staff-id="{{ $staff->id }}"
                        data-staff-attribute="{{ $staff->staff_attribute_enum->value }}"
                        data-is-active="{{ $staff->is_active ? '1' : '0' }}"
                        data-search-text="{{ mb_strtolower($rawSearchText . ' ' . $normalizedSearchKey, 'UTF-8') }}"
                        data-sort-name="{{ $staff->name }}"
                        data-sort-kana="{{ $staff->kana ?? '' }}"
                        data-sort-affiliation="{{ $staff->affiliation ?? '' }}"
                        data-sort-attribute="{{ $staff->staff_attribute_enum->value }}"
                        data-staff="{{ $payloadJson }}">
                        <!-- 氏名（先頭に稼働状況アイコン + クリックで詳細モーダル） -->
                        <td class="px-3.5 py-2.5 font-bold whitespace-nowrap">
                            <div class="flex items-center space-x-2">
                                @if($staff->is_active)
                                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-100 shrink-0"
                                        title="稼働可能"
                                        aria-label="稼働可能"></span>
                                @else
                                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-slate-300 border border-slate-400 shrink-0"
                                        title="停止中"
                                        aria-label="停止中"></span>
                                @endif
                                <button type="button"
                                    class="btn-view-staff font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left">
                                    {{ $staff->name }}
                                </button>
                            </div>
                        </td>

                        <!-- フリガナ -->
                        <td class="px-3.5 py-2.5 text-slate-500 font-mono text-[11px] whitespace-nowrap">{{ $staff->kana ?: '—' }}</td>

                        <!-- 所属団体・地域会等 -->
                        <td class="px-3.5 py-2.5 text-slate-700">{{ $staff->affiliation ?: '—' }}</td>

                        <!-- 属性 -->
                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ $presenter->attributeBadgeClasses() }}">
                                {{ $presenter->attributeLabel() }}
                            </span>
                        </td>

                        <!-- 操作 -->
                        <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                @can('viewToken', $staff)
                                <button type="button"
                                    class="btn-open-staff-qr inline-flex items-center space-x-1 px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                    data-qr-url="{{ route('staff.qr', $staff) }}"
                                    title="QRコード・マイシフトURL・名札PDFを表示">
                                    <span>🔳</span>
                                    <span>QRコード</span>
                                </button>
                                @endcan

                                @can('update', $staff)
                                <x-ui.button variant="edit" size="xs" class="btn-edit-staff">
                                    <span>✏️</span>
                                    <span>編集</span>
                                </x-ui.button>
                                @endcan

                                @can('delete', $staff)
                                <x-ui.button variant="delete" size="xs" class="btn-delete-staff">
                                    <span>🗑️</span>
                                    <span>削除</span>
                                </x-ui.button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr id="staff-db-empty-row">
                        <td colspan="5">
                            <x-ui.empty-state icon="👷" title="登録されているスタッフは見つかりませんでした。" />
                        </td>
                    </tr>
                    @endforelse

                    @if($staffMembers->isNotEmpty())
                    <tr id="staff-filter-empty-row" class="hidden">
                        <td colspan="5">
                            <x-ui.empty-state icon="🔍" title="条件に一致するスタッフが見つかりませんでした。" />
                        </td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    @include('staff._detail_modal')
    @include('staff._form_modal')
    @include('staff._qr_modal')
    @include('staff._delete_modal')
</div>

@vite(['resources/js/staff.js'])
</x-layouts.app>
