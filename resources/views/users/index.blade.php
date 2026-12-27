<x-layouts.app title="ユーザー管理">
@php
    $actor = auth()->user();
    $actorIsAdmin = $actor?->isAdmin() ?? false;
    $canOpenAnyForm = ($actor?->can('create', App\Models\User::class) ?? false)
        || ($actor !== null && $actor->can('update', $actor));
    $hasUserFormErrors = $errors->any();
@endphp

<div id="user-management-app"
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5"
    data-initial-role="{{ $activeRole }}"
    data-initial-status="{{ $activeStatus }}"
    data-initial-sort="{{ $activeSort }}"
    data-initial-direction="{{ $activeDirection }}"
    data-store-url="{{ route('users.store') }}"
    data-actor-is-admin="{{ $actorIsAdmin ? '1' : '0' }}">

    <!-- ヘッダーエリア -->
    <x-page-header
        title="ユーザー管理"
        icon="👥"
        description="本部管理者およびオペレーターアカウントの閲覧・管理">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">🗂️ マスター・設定</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold shrink-0">🔐 ユーザー管理</span>
        </x-slot:breadcrumbs>
        <x-slot:badges>
            <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0">
                全 {{ $totalUsersCount }} アカウント
            </span>
        </x-slot:badges>
        @can('create', App\Models\User::class)
        <x-slot:actions>
            <x-ui.button variant="header-action" id="btn-open-create-user" type="button" data-store-url="{{ route('users.store') }}">
                <span>➕</span>
                <span>新規ユーザー登録</span>
            </x-ui.button>
        </x-slot:actions>
        @endcan
    </x-page-header>

    <x-section-tabs label="開催・システム管理セクション" active="users" :tabs="\App\Presenters\NavigationPresenter::systemMasterTabs(auth()->user())" />

    <x-ui.validation-errors title="入力内容を確認してください" />

    <!-- 非同期検索・トグル絞り込みバー -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-2.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <!-- フリーワード検索（即時絞り込み） -->
            <div class="relative flex-1 max-w-md">
                <label for="user-filter-search" class="sr-only">フリーワード検索</label>
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none">🔍</span>
                <input type="search"
                    id="user-filter-search"
                    value="{{ $search }}"
                    placeholder="氏名・メールアドレスで絞り込み..."
                    class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <!-- 表示件数インジケータ -->
            <div class="text-[11px] text-slate-500 font-mono shrink-0">
                表示中: <span id="user-visible-count" class="font-bold text-slate-800">{{ $totalUsersCount }}</span> / 全 <span id="user-total-count">{{ $totalUsersCount }}</span> 名
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs pt-1 border-t border-slate-200/70">
            <!-- 権限ロールトグル切り替え -->
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="権限ロールで絞り込み">
                <span class="text-[11px] font-bold text-slate-600 mr-0.5">権限ロール:</span>
                <button type="button"
                    data-filter-role="all"
                    aria-pressed="{{ $activeRole === 'all' ? 'true' : 'false' }}"
                    class="user-role-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeRole === 'all' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                    すべて（{{ $roleCounts['all'] ?? 0 }}）
                </button>
                <button type="button"
                    data-filter-role="admin"
                    aria-pressed="{{ $activeRole === 'admin' ? 'true' : 'false' }}"
                    class="user-role-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeRole === 'admin' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                    🛡️ 管理者（{{ $roleCounts['admin'] ?? 0 }}）
                </button>
                <button type="button"
                    data-filter-role="operator"
                    aria-pressed="{{ $activeRole === 'operator' ? 'true' : 'false' }}"
                    class="user-role-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeRole === 'operator' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                    オペレーター（{{ $roleCounts['operator'] ?? 0 }}）
                </button>
                @if(($roleCounts['viewer'] ?? 0) > 0)
                <button type="button"
                    data-filter-role="viewer"
                    aria-pressed="{{ $activeRole === 'viewer' ? 'true' : 'false' }}"
                    class="user-role-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeRole === 'viewer' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                    閲覧者（{{ $roleCounts['viewer'] ?? 0 }}）
                </button>
                @endif
            </div>

            <!-- アカウント状態トグル切り替え -->
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="アカウント状態で絞り込み">
                <span class="text-[11px] font-bold text-slate-600 mr-0.5">アカウント状態:</span>
                <button type="button"
                    data-filter-status="all"
                    aria-pressed="{{ $activeStatus === 'all' ? 'true' : 'false' }}"
                    class="user-status-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeStatus === 'all' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                    すべて（{{ $statusCounts['all'] ?? 0 }}）
                </button>
                <button type="button"
                    data-filter-status="1"
                    aria-pressed="{{ $activeStatus === '1' ? 'true' : 'false' }}"
                    class="user-status-filter-btn inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeStatus === '1' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-emerald-50' }}">
                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                    <span>有効（{{ $statusCounts['1'] ?? 0 }}）</span>
                </button>
                <button type="button"
                    data-filter-status="0"
                    aria-pressed="{{ $activeStatus === '0' ? 'true' : 'false' }}"
                    class="user-status-filter-btn inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeStatus === '0' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100' }}">
                    <span class="inline-block w-2 h-2 rounded-full bg-slate-400 shrink-0" aria-hidden="true"></span>
                    <span>停止中（{{ $statusCounts['0'] ?? 0 }}）</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ユーザー一覧テーブル（全件表示・即時ソート対応） -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold select-none">
                    <tr>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'id' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="user-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="id">
                                <span>ID</span>
                                <span class="user-sort-indicator text-[10px] leading-none {{ $activeSort === 'id' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'id' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'name' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="user-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="name">
                                <span>氏名</span>
                                <span class="user-sort-indicator text-[10px] leading-none {{ $activeSort === 'name' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'name' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'email' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="user-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="email">
                                <span>メールアドレス</span>
                                <span class="user-sort-indicator text-[10px] leading-none {{ $activeSort === 'email' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'email' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'role' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="user-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="role">
                                <span>ロール</span>
                                <span class="user-sort-indicator text-[10px] leading-none {{ $activeSort === 'role' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'role' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'is_active' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="user-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="is_active">
                                <span>状態</span>
                                <span class="user-sort-indicator text-[10px] leading-none {{ $activeSort === 'is_active' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'is_active' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 whitespace-nowrap" aria-sort="{{ $activeSort === 'last_login_at' ? ($activeDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                            <button type="button" class="user-sort-btn inline-flex items-center gap-1 hover:text-indigo-600 transition cursor-pointer group" data-sort-column="last_login_at">
                                <span>最終ログイン</span>
                                <span class="user-sort-indicator text-[10px] leading-none {{ $activeSort === 'last_login_at' ? 'text-indigo-600 font-bold' : 'text-slate-300 group-hover:text-slate-500' }}" aria-hidden="true">
                                    {{ $activeSort === 'last_login_at' ? ($activeDirection === 'asc' ? '▲' : '▼') : '⇅' }}
                                </span>
                            </button>
                        </th>
                        <th scope="col" class="px-3.5 py-2.5 text-right whitespace-nowrap">操作</th>
                    </tr>
                </thead>
                <tbody id="user-table-body" class="divide-y divide-slate-100">
                    @forelse($users as $user)
                    @php
                        $presenter = $user->presenter();
                        $payloadJson = json_encode($presenter->toModalPayload($actor), JSON_UNESCAPED_UNICODE);
                        $searchHaystack = mb_strtolower(trim($user->name.' '.$user->email), 'UTF-8');
                    @endphp
                    <tr class="user-row hover:bg-slate-50/50 transition {{ !$user->is_active ? 'bg-slate-50/60 opacity-75' : '' }}"
                        data-user-id="{{ $user->id }}"
                        data-role="{{ $user->role }}"
                        data-is-active="{{ $user->is_active ? '1' : '0' }}"
                        data-search-text="{{ $searchHaystack }}"
                        data-sort-id="{{ $user->id }}"
                        data-sort-name="{{ $user->name }}"
                        data-sort-email="{{ $user->email }}"
                        data-sort-role="{{ $user->role }}"
                        data-sort-active="{{ $user->is_active ? '1' : '0' }}"
                        data-sort-last-login="{{ $user->last_login_at?->timestamp ?? 0 }}"
                        data-user="{{ $payloadJson }}">
                        <td class="px-3.5 py-2.5 font-mono text-slate-400 whitespace-nowrap">#{{ $user->id }}</td>
                        <td class="px-3.5 py-2.5 font-bold whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                @if($actor?->can('view', $user))
                                    <button type="button"
                                        class="btn-view-user font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left">
                                        {{ $user->name }}
                                    </button>
                                @else
                                    <span class="font-bold text-slate-800">{{ $user->name }}</span>
                                @endif
                                @if($user->id === $actor?->id)
                                    <span class="text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded font-normal">あなた</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-3.5 py-2.5 font-mono text-slate-600">{{ $user->email }}</td>
                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] border {{ $presenter->roleBadgeClasses() }}">
                                @if($presenter->roleIcon() !== '')
                                    <span class="mr-1">{{ $presenter->roleIcon() }}</span>
                                @endif
                                <span>{{ $presenter->roleLabel() }}</span>
                            </span>
                        </td>
                        <td class="px-3.5 py-2.5 whitespace-nowrap">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $presenter->statusBadgeClasses() }}">
                                {{ $user->is_active ? '● 有効' : '× 停止中' }}
                            </span>
                        </td>
                        <td class="px-3.5 py-2.5 text-slate-500 font-mono text-[11px] whitespace-nowrap">
                            {{ $user->last_login_at?->format('Y/m/d H:i') ?? '未ログイン' }}
                        </td>
                        <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                @can('update', $user)
                                <button type="button"
                                    class="btn-edit-user inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                    <span>✏️</span>
                                    <span>編集</span>
                                </button>
                                @endcan

                                @can('delete', $user)
                                <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline-block" data-confirm="ユーザー「{{ $user->name }}」を削除しますか？">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button variant="delete" size="xs" type="submit">
                                        <span>🗑️</span>
                                        <span>削除</span>
                                    </x-ui.button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <x-ui.empty-state icon="👥" title="登録されているユーザーはありません。" />
                        </td>
                    </tr>
                    @endforelse
                    <tr id="user-filter-empty-row" class="hidden">
                        <td colspan="7" class="py-8">
                            <x-ui.empty-state icon="🔍" title="条件に一致するユーザーは見つかりませんでした。" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- 1. 閲覧専用詳細モーダル -->
<div id="modal-user-detail" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="user-detail-modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden my-auto">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                <h3 id="user-detail-modal-title" class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                    <span>👥</span>
                    <span>ユーザー詳細</span>
                </h3>
                <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                    <span class="sr-only">閉じる</span>
                    <span class="text-lg leading-none">✕</span>
                </button>
            </div>
            <div class="p-4 sm:p-6 space-y-5 text-xs flex-1 min-h-0 overflow-y-auto">
                <div class="flex items-center space-x-4 pb-4 border-b border-slate-100">
                    <div id="detail-user-initial" class="w-12 h-12 bg-indigo-100 text-indigo-700 rounded-2xl flex items-center justify-center text-xl font-bold shrink-0">
                        U
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center flex-wrap gap-1.5">
                            <span id="detail-user-name" class="text-base font-bold text-slate-900">—</span>
                            <span id="detail-user-self-badge" class="hidden text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded font-normal">あなた</span>
                            <span id="detail-user-id" class="text-[11px] font-mono text-slate-400"></span>
                        </div>
                        <p id="detail-user-email" class="text-xs font-mono text-slate-500 mt-0.5 truncate">—</p>
                    </div>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl">
                        <dt class="font-bold text-slate-500 text-[11px] mb-1">権限ロール</dt>
                        <dd id="detail-user-role" class="text-xs font-bold text-slate-900">—</dd>
                    </div>
                    <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl">
                        <dt class="font-bold text-slate-500 text-[11px] mb-1">アカウント状態</dt>
                        <dd id="detail-user-status" class="text-xs font-bold text-slate-900">—</dd>
                    </div>
                    <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl">
                        <dt class="font-bold text-slate-500 text-[11px] mb-1">最終ログイン日時</dt>
                        <dd id="detail-user-last-login" class="text-xs font-mono font-bold text-slate-800">—</dd>
                    </div>
                    <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl">
                        <dt class="font-bold text-slate-500 text-[11px] mb-1">アカウント作成日時</dt>
                        <dd id="detail-user-created-at" class="text-xs font-mono font-bold text-slate-800">—</dd>
                    </div>
                </dl>
            </div>
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end shrink-0">
                <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">閉じる</x-ui.button>
            </div>
        </div>
    </div>
</div>

@if($canOpenAnyForm)
<!-- 2. 新規登録・編集モーダル -->
<div id="modal-user-form"
    class="hidden fixed inset-0 z-50 overflow-y-auto"
    aria-labelledby="user-form-modal-title"
    role="dialog"
    aria-modal="true"
    data-reopen-on-error="{{ $hasUserFormErrors ? '1' : '0' }}"
    data-old-action="{{ old('_form_action', route('users.store')) }}"
    data-old-method="{{ old('_form_method', 'POST') }}"
    data-old-is-self="{{ old('_is_self', '0') }}"
    data-old-role="{{ old('role', 'operator') }}">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden my-auto">
            <form id="form-user-mutation" method="POST" action="{{ old('_form_action', route('users.store')) }}" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" id="user-form-method" name="_method" value="{{ old('_form_method', 'POST') }}">
                <input type="hidden" id="user-form-action-mirror" name="_form_action" value="{{ old('_form_action', route('users.store')) }}">
                <input type="hidden" id="user-form-method-mirror" name="_form_method" value="{{ old('_form_method', 'POST') }}">
                <input type="hidden" id="user-form-self-mirror" name="_is_self" value="{{ old('_is_self', '0') }}">

                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                    <h3 id="user-form-modal-title" class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                        <span>👥</span>
                        <span>{{ $actor?->can('create', App\Models\User::class) ? '新規ユーザー登録' : 'ユーザー情報の編集' }}</span>
                    </h3>
                    <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                        <span class="sr-only">閉じる</span>
                        <span class="text-lg leading-none">✕</span>
                    </button>
                </div>

                <div class="p-4 sm:p-6 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                    <!-- 氏名 -->
                    <div>
                        <label for="user_name" class="block font-bold text-slate-700 mb-1">氏名 <span class="text-red-500">*</span></label>
                        <input type="text" id="user_name" name="name" value="{{ old('name') }}" required maxlength="255"
                            placeholder="山田 太郎"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- メールアドレス -->
                    <div>
                        <label for="user_email" class="block font-bold text-slate-700 mb-1">メールアドレス <span class="text-red-500">*</span></label>
                        <input type="email" id="user_email" name="email" value="{{ old('email') }}" required maxlength="255"
                            placeholder="user@example.com"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- 権限ロール・有効状態（管理者のみ操作可能） -->
                    <div id="user-role-admin-section" class="space-y-3 {{ $actorIsAdmin ? '' : 'hidden' }}">
                        <div>
                            <span class="block font-bold text-slate-700 mb-1.5">権限ロール <span class="text-red-500">*</span></span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label class="flex items-center p-2.5 border rounded-lg cursor-pointer hover:bg-slate-50 transition border-slate-200">
                                    <input type="radio" id="user_role_operator" name="role" value="operator" {{ old('role', 'operator') === 'operator' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500">
                                    <div class="ml-2">
                                        <span class="block text-xs font-bold text-slate-800">本部オペレーター</span>
                                        <span class="block text-[11px] text-slate-500">タイムテーブル・機材管理・閲覧</span>
                                    </div>
                                </label>
                                <label class="flex items-center p-2.5 border rounded-lg cursor-pointer hover:bg-slate-50 transition border-slate-200">
                                    <input type="radio" id="user_role_admin" name="role" value="admin" {{ old('role') === 'admin' ? 'checked' : '' }} class="text-indigo-600 focus:ring-indigo-500">
                                    <div class="ml-2">
                                        <span class="block text-xs font-bold text-slate-800">システム管理者</span>
                                        <span class="block text-[11px] text-slate-500">ユーザー管理含む全権限</span>
                                    </div>
                                </label>
                            </div>
                            <p id="user-self-role-warning" class="hidden text-[11px] text-amber-600 mt-1">
                                ※ 自分自身のアカウントのロールを降格することはできません。
                            </p>
                        </div>

                        <div>
                            <label class="flex items-center space-x-2 cursor-pointer">
                                <input type="checkbox" id="user_is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span id="user-is-active-label" class="text-xs font-bold text-slate-700">アカウントを直ちに有効化する</span>
                            </label>
                            <p id="user-self-active-warning" class="hidden text-[11px] text-amber-600 mt-0.5">
                                ※ 自分自身のアカウントを停止することはできません。
                            </p>
                        </div>
                    </div>

                    <!-- 権限ロール読み取り専用表示（非管理者による自身編集時） -->
                    <div id="user-role-readonly-section" class="hidden p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-xs space-y-1">
                        <span class="font-bold text-slate-500">現在の権限ロール:</span>
                        <span id="user-readonly-role-label" class="font-bold text-slate-800 ml-1">本部オペレーター (operator)</span>
                        <p class="text-[11px] text-slate-400">※ ロールの変更はシステム管理者にお問い合わせください。</p>
                    </div>

                    <!-- パスワード -->
                    <div class="pt-3 border-t border-slate-100 space-y-3">
                        <div id="user-password-edit-hint" class="hidden font-bold text-slate-800">
                            パスワード変更（変更する場合のみ入力）
                        </div>
                        <div id="user-current-password-group" class="hidden">
                            <label for="user_current_password" class="block font-bold text-slate-700 mb-1">
                                <span>現在のパスワード</span>
                                <span class="text-slate-400 font-normal">(パスワード変更時は必須)</span>
                            </label>
                            <input type="password" id="user_current_password" name="current_password" autocomplete="current-password" disabled
                                placeholder="現在のパスワードを入力"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="user_password" class="block font-bold text-slate-700 mb-1">
                                <span id="user-password-label">初期パスワード</span>
                                <span id="user-password-required-mark" class="text-red-500">* (10文字以上・英数字混在)</span>
                            </label>
                            <input type="password" id="user_password" name="password" required minlength="10"
                                placeholder="••••••••••"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="user_password_confirmation" class="block font-bold text-slate-700 mb-1">
                                <span id="user-password-confirm-label">パスワード（確認用）</span>
                                <span id="user-password-confirm-required-mark" class="text-red-500">*</span>
                            </label>
                            <input type="password" id="user_password_confirmation" name="password_confirmation" required minlength="10"
                                placeholder="••••••••••"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                </div>

                <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2 shrink-0">
                    <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit" id="user-form-submit-btn">
                        {{ $actor?->can('create', App\Models\User::class) ? 'ユーザーを登録する' : '更新を保存する' }}
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@vite(['resources/js/users.js'])
</x-layouts.app>
