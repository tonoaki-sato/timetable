<!-- 右側: グローバル検索・通知ベル・ユーザー情報 & ログアウト -->
<div class="flex items-center space-x-2 lg:space-x-2.5 shrink-0">
    @auth
    @php
        $authUser = Auth::user();
        $roleEnum = $authUser->role_enum;
        $roleBadgeClass = match ($roleEnum) {
            \App\Enums\UserRole::Admin => 'bg-purple-900/80 text-purple-200 border-purple-500/40',
            \App\Enums\UserRole::Operator => 'bg-indigo-900/70 text-indigo-200 border-indigo-500/40',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    @endphp
    <div class="flex items-center space-x-1.5 sm:space-x-2 shrink-0">
        <!-- グローバルクイック検索トリガー (Ctrl+K) -->
        <button type="button"
            id="btn-open-quick-search"
            data-action="open-quick-search"
            aria-label="クイック検索 (Ctrl+K)"
            title="システム横断検索・コマンドパレット (Ctrl+K / Cmd+K)"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 rounded-lg text-xs font-medium transition cursor-pointer whitespace-nowrap shrink-0">
            <span>🔍</span>
            <span class="hidden sm:inline whitespace-nowrap">検索</span>
            <kbd class="hidden xl:inline-block whitespace-nowrap px-1 py-0.2 bg-slate-900 border border-slate-700 rounded text-[10px] font-mono text-slate-400">Ctrl K</kbd>
        </button>

        @include('components.layouts.partials.notification-bell')

        <!-- ヘルプ・公開ページメニュー -->
        <div class="nav-dropdown relative shrink-0">
            <button type="button"
                id="header-help-menu-trigger"
                aria-label="ヘルプ・マニュアル"
                title="操作マニュアル・幹事会プレゼン・公開フォーム"
                class="dropdown-trigger inline-flex items-center justify-center p-1.5 text-slate-300 hover:text-white hover:bg-slate-800 rounded-lg transition cursor-pointer">
                <span class="text-sm leading-none">❓</span>
            </button>

            <div class="dropdown-menu hidden absolute right-0 mt-1.5 w-60 max-h-[calc(100vh-4.5rem)] overflow-y-auto bg-slate-900 border border-slate-700/80 rounded-2xl shadow-xl p-1.5 z-50 space-y-0.5 text-xs">
                <div class="px-2.5 py-1.5 border-b border-slate-800 text-[11px] font-bold text-slate-300">
                    ヘルプ・資料・公開ページ
                </div>
                <a href="{{ route('manual.index') }}"
                    class="flex items-center space-x-2 px-2.5 py-2 rounded-xl text-slate-200 hover:bg-slate-800 hover:text-white transition font-medium">
                    <span>📖</span>
                    <span>操作マニュアル</span>
                </a>
                <a href="{{ route('presentation.index') }}"
                    class="flex items-center space-x-2 px-2.5 py-2 rounded-xl text-slate-200 hover:bg-slate-800 hover:text-white transition font-medium">
                    <span>📽️</span>
                    <span>幹事会プレゼン</span>
                </a>
                <a href="{{ route('staff.join') }}" target="_blank"
                    class="flex items-center justify-between px-2.5 py-2 rounded-xl text-slate-200 hover:bg-slate-800 hover:text-white transition font-medium">
                    <span class="flex items-center space-x-2">
                        <span>🌐</span>
                        <span>セルフ登録フォーム</span>
                    </span>
                    <span class="text-[10px] text-slate-400">↗</span>
                </a>
            </div>
        </div>

        <div class="text-right hidden sm:block shrink-0">
            <div class="text-xs font-bold text-white flex items-center justify-end space-x-1.5 whitespace-nowrap">
                <span class="text-[11px] text-slate-300 truncate max-w-[100px]">{{ $authUser->name }}</span>
                <span class="{{ $roleBadgeClass }} border text-[9px] px-1.5 py-0.2 rounded font-bold whitespace-nowrap shrink-0">
                    {{ $roleEnum?->label() ?? 'オペレーター' }}
                </span>
            </div>
        </div>

        <!-- プロフィールショートカット -->
        @can('viewAny', App\Models\User::class)
        <a href="{{ route('profile') }}"
            class="p-1.5 text-slate-300 hover:text-white hover:bg-slate-800 rounded-lg transition shrink-0"
            title="プロフィール確認">
            <span class="text-xs">👤</span>
        </a>
        @endcan

        <!-- ログアウトフォーム -->
        <form action="{{ route('logout') }}" method="POST" class="inline shrink-0">
            @csrf
            <button type="submit"
                data-confirm="ログアウトしますか？"
                class="px-2 py-1 bg-slate-800 hover:bg-red-600 hover:text-white text-slate-300 text-xs font-medium rounded-lg border border-slate-700 hover:border-red-600 transition flex items-center gap-1 cursor-pointer whitespace-nowrap shrink-0">
                <span>🚪</span>
                <span class="hidden lg:inline whitespace-nowrap">ログアウト</span>
            </button>
        </form>
    </div>
    @endauth
</div>
