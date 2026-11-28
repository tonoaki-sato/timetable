@php
    $ctx = $workspaceContext ?? $nav->workspaceContext();
    $selectedEdition = $ctx?->edition;
    $selectedTimetable = $ctx?->timetable;
    $currentMode = $ctx?->mode ?? \App\Enums\WorkspaceMode::Planning;
    $editions = $ctx?->editions ?? collect();
    $activeTimetables = $ctx?->activeTimetables ?? collect();
    $completedTimetables = $ctx?->completedTimetables ?? collect();
    $currentUri = request()->getRequestUri();
@endphp
<header class="bg-slate-900 border-b border-slate-800 text-white sticky top-0 z-40 shadow-md print:hidden">
    <div class="px-3 sm:px-4 lg:px-5">
        <div class="flex items-center justify-between h-14 gap-2">

            <!-- 左側: サイドバー開閉トグル + システムロゴ -->
            <div class="flex items-center space-x-2 min-w-0 shrink-0">
                @auth
                <button type="button"
                    id="btn-toggle-sidebar"
                    data-action="toggle-sidebar"
                    aria-label="サイドバーを開閉 (ショートカット: [)"
                    title="メニュー開閉 ([)"
                    class="hidden md:inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700/80 transition cursor-pointer shrink-0">
                    <span class="text-sm leading-none">☰</span>
                </button>
                @endauth

                <a href="{{ route('dashboard') }}" class="flex items-center space-x-2 group shrink-0">
                    <span class="text-xl transition group-hover:scale-110 shrink-0">🏮</span>
                    <div class="min-w-0">
                        <span class="font-bold text-sm tracking-tight text-white group-hover:text-indigo-300 transition whitespace-nowrap">
                            まつり総合管理システム
                        </span>
                    </div>
                </a>
            </div>

            <!-- 中央: グローバルコンテキストバー（回次 × 運行日 × 準備/当日モード） -->
            @auth
            <div class="hidden lg:flex items-center gap-1.5 min-w-0">
                <!-- 1. 開催回次セレクタ -->
                @if($editions->isNotEmpty())
                <form action="{{ route('workspace-context.update') }}" method="POST" class="inline-flex items-center">
                    @csrf
                    <input type="hidden" name="changed_field" value="edition">
                    <input type="hidden" name="current_url" value="{{ $currentUri }}">
                    <label for="global-edition-select" class="sr-only">対象開催回次</label>
                    <select id="global-edition-select"
                        name="festival_edition_id"
                        data-auto-submit
                        title="対象開催回次を切り替え"
                        class="bg-slate-800 hover:bg-slate-700/90 border border-slate-700 rounded-lg text-xs font-bold text-slate-100 py-1.5 pl-2.5 pr-6 focus:outline-none focus:ring-1 focus:ring-indigo-400 cursor-pointer max-w-[165px]">
                        @foreach($editions as $ed)
                            <option value="{{ $ed->id }}" {{ $selectedEdition?->id === $ed->id ? 'selected' : '' }}>
                                🗓️ {{ $ed->year }}年{{ $ed->edition_number ? " 第{$ed->edition_number}回" : '' }}
                            </option>
                        @endforeach
                    </select>
                </form>
                @endif

                <!-- 2. 運行日セレクタ -->
                <form action="{{ route('workspace-context.update') }}" method="POST" class="inline-flex items-center">
                    @csrf
                    <input type="hidden" name="changed_field" value="timetable">
                    <input type="hidden" name="current_url" value="{{ $currentUri }}">
                    <label for="global-timetable-select" class="sr-only">対象運行日</label>
                    <select id="global-timetable-select"
                        name="timetable_id"
                        data-auto-submit
                        title="対象運行日を切り替え"
                        class="bg-slate-800 hover:bg-slate-700/90 border border-slate-700 rounded-lg text-xs font-bold text-slate-100 py-1.5 pl-2.5 pr-6 focus:outline-none focus:ring-1 focus:ring-indigo-400 cursor-pointer max-w-[230px]">
                        @if($activeTimetables->isEmpty() && $completedTimetables->isEmpty())
                            <option value="" disabled selected>⏱️ 運行日未登録</option>
                        @else
                            @if($activeTimetables->isNotEmpty())
                                <optgroup label="開催予定・運行中">
                                    @foreach($activeTimetables as $tt)
                                        <option value="{{ $tt->id }}" {{ $selectedTimetable?->id === $tt->id ? 'selected' : '' }}>
                                            ⏱️ {{ $tt->target_date ? $tt->target_date->format('m/d') . ' ' : '' }}{{ $tt->name }}{{ $tt->status === 'active' ? ' (運行中)' : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($completedTimetables->isNotEmpty())
                                <optgroup label="運行完了（アーカイブ）">
                                    @foreach($completedTimetables as $tt)
                                        <option value="{{ $tt->id }}" {{ $selectedTimetable?->id === $tt->id ? 'selected' : '' }}>
                                            📦 {{ $tt->target_date ? $tt->target_date->format('Y/m/d') . ' ' : '' }}{{ $tt->name }} (運行完了)
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endif
                    </select>
                </form>

                <!-- 3. 準備モード / 当日モード 切替ピル -->
                <div class="inline-flex items-center p-0.5 rounded-lg bg-slate-800 border border-slate-700 shrink-0" role="group" aria-label="運用モード切り替え">
                    <form action="{{ route('workspace-context.update') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="changed_field" value="mode">
                        <input type="hidden" name="mode" value="planning">
                        <input type="hidden" name="current_url" value="{{ $currentUri }}">
                        <button type="submit"
                            id="btn-mode-planning"
                            class="px-2 py-1 rounded-md text-[11px] font-bold transition flex items-center space-x-1 cursor-pointer whitespace-nowrap {{ $currentMode === \App\Enums\WorkspaceMode::Planning ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' }}">
                            <span>📋</span>
                            <span>準備</span>
                        </button>
                    </form>
                    <form action="{{ route('workspace-context.update') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="changed_field" value="mode">
                        <input type="hidden" name="mode" value="operations">
                        <input type="hidden" name="current_url" value="{{ $currentUri }}">
                        <button type="submit"
                            id="btn-mode-operations"
                            class="px-2 py-1 rounded-md text-[11px] font-bold transition flex items-center space-x-1 cursor-pointer whitespace-nowrap {{ $currentMode === \App\Enums\WorkspaceMode::Operations ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' }}">
                            <span>🟢</span>
                            <span>当日</span>
                        </button>
                    </form>
                </div>
            </div>
            @endauth

            <!-- 右側: グローバル検索・通知ベル・ユーザー情報・ログアウト -->
            @include('components.layouts.partials.header-utilities')

        </div>
    </div>

    @include('components.layouts.partials.mobile-nav')
    @include('components.layouts.partials.registration-setting-modal')
</header>
