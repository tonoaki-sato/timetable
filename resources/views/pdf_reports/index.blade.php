<x-layouts.app title="帳票センター（PDF出力）">
    @php
        $latestSnap = $center->snapshotSummary['latest'];
    @endphp
    <div id="pdf-reports-root"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5"
        data-edition-id="{{ $center->edition->id }}"
        data-staff-scope="{{ $center->staffScope }}"
        data-target-date="{{ $center->targetDate ?? '' }}"
        data-active-tab="{{ $center->activeTab }}"
        data-can-view-sensitive="{{ $center->canViewSensitive ? '1' : '0' }}">

        <!-- ページヘッダー -->
        <x-page-header
            title="帳票センター（PDF出力）"
            icon="📄"
            description="開催回次ごとの全PDF帳票の即時出力と、確定版スナップショットの保存・履歴管理を行います。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">🏠 ホーム・司令塔</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📄 帳票センター</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                @if($center->canCreateSnapshot)
                    <x-ui.button variant="header-action" type="button" id="btn-open-bulk-snapshot" disabled>
                        <span>📦</span>
                        <span>選択帳票を一括確定保存</span>
                        <span id="bulk-selected-count" class="px-1.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-bold">0</span>
                    </x-ui.button>
                @endif
            </x-slot:actions>
        </x-page-header>

        <x-ui.validation-errors title="スナップショット処理の入力内容にエラーがあります。" />

        <!-- KPI / サマリーカード（4列） -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold text-slate-500">対象開催回次</div>
                    <div class="text-sm font-bold text-slate-900 mt-1 truncate">{{ $center->edition->name }}</div>
                    <div class="text-[11px] text-slate-500 mt-0.5 font-mono">{{ $center->edition->year }}年 / {{ $center->edition->status_enum->label() }}</div>
                </div>
                <span class="w-9 h-9 rounded-lg bg-indigo-50 border border-indigo-100 flex items-center justify-center text-lg shrink-0">🗓️</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold text-slate-500">出力可能帳票</div>
                    <div class="text-xl font-bold text-slate-900 mt-0.5 font-mono">{{ $center->totalReportTypes }}<span class="text-xs font-sans text-slate-500 ml-1">種</span></div>
                    <div class="text-[11px] text-slate-500 mt-0.5">選択可能 {{ $center->totalSelectableItems }} 項目</div>
                </div>
                <span class="w-9 h-9 rounded-lg bg-sky-50 border border-sky-100 flex items-center justify-center text-lg shrink-0">📑</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold text-slate-500">保存済み確定版</div>
                    <div class="text-xl font-bold text-slate-900 mt-0.5 font-mono">{{ $center->snapshotSummary['total'] }}<span class="text-xs font-sans text-slate-500 ml-1">件</span></div>
                    <div class="text-[11px] text-slate-500 mt-0.5">ロック保護 {{ $center->snapshotSummary['locked'] }} 件</div>
                </div>
                <span class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-100 flex items-center justify-center text-lg shrink-0">🗄️</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex items-center justify-between">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold text-slate-500">最新確定版</div>
                    @if($latestSnap)
                        <div class="text-xs font-bold text-slate-900 mt-1 truncate" title="{{ $latestSnap->version_label }}">{{ $latestSnap->version_label }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5 font-mono">{{ $latestSnap->presenter()->createdAtShortLabel() }}</div>
                    @else
                        <div class="text-sm font-bold text-slate-400 mt-1">未保存</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">確定保存で履歴を記録</div>
                    @endif
                </div>
                <span class="w-9 h-9 rounded-lg bg-emerald-50 border border-emerald-100 flex items-center justify-center text-lg shrink-0">🔒</span>
            </div>
        </div>

        <!-- 認証・セキュリティ通知バー -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
            <div class="flex items-center space-x-2">
                <span>🔐</span>
                <span>この画面および全PDFダウンロード・スナップショットは<strong>ログイン認証必須</strong>（非公開ストレージ保管）です。</span>
            </div>
            @if(! $center->canViewSensitive)
                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold">
                    閲覧者モード：個人情報を含む帳票・確定版は制限されています
                </span>
            @endif
        </div>

        <!-- タブ切替 & 開催回次 / 共通オプション フィルターバー -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-2.5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <!-- タブ切替 -->
                <div class="inline-flex items-center p-0.5 rounded-lg bg-slate-200/80 border border-slate-300/60 self-start" role="tablist" aria-label="表示切替">
                    <button type="button"
                        role="tab"
                        id="tab-btn-catalog"
                        data-tab-target="catalog"
                        aria-selected="{{ $center->activeTab === 'catalog' ? 'true' : 'false' }}"
                        class="px-3 py-1.5 rounded-md text-xs font-bold transition cursor-pointer {{ $center->activeTab === 'catalog' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        📄 最新PDF出力（{{ $center->totalReportTypes }}種）
                    </button>
                    <button type="button"
                        role="tab"
                        id="tab-btn-snapshots"
                        data-tab-target="snapshots"
                        aria-selected="{{ $center->activeTab === 'snapshots' ? 'true' : 'false' }}"
                        class="px-3 py-1.5 rounded-md text-xs font-bold transition cursor-pointer {{ $center->activeTab === 'snapshots' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        🗄️ 確定スナップショット履歴（{{ $center->snapshotSummary['total'] }}）
                    </button>
                </div>

                <!-- 回次・共通オプション -->
                <form method="GET" action="{{ route('pdf-reports.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="hidden" name="tab" id="filter-active-tab-input" value="{{ $center->activeTab }}">

                    <div class="flex items-center space-x-1.5">
                        <label for="pdf-edition-select" class="font-bold text-slate-600 whitespace-nowrap">開催回次:</label>
                        <select id="pdf-edition-select" name="festival_edition_id" data-auto-submit
                            class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                            @foreach($center->editions as $ed)
                                <option value="{{ $ed->id }}" {{ $ed->id === $center->edition->id ? 'selected' : '' }}>
                                    {{ $ed->name }}（{{ $ed->year }}年）
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center space-x-1.5">
                        <label for="pdf-staff-scope-select" class="font-bold text-slate-600 whitespace-nowrap">スタッフ対象:</label>
                        <select id="pdf-staff-scope-select" name="staff_scope" data-auto-submit
                            class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                            <option value="edition" {{ $center->staffScope === 'edition' ? 'selected' : '' }}>当該回次配置のみ</option>
                            <option value="all" {{ $center->staffScope === 'all' ? 'selected' : '' }}>全稼働スタッフ</option>
                        </select>
                    </div>

                    @if($center->timetables->isNotEmpty())
                        <div class="flex items-center space-x-1.5">
                            <label for="pdf-target-date-select" class="font-bold text-slate-600 whitespace-nowrap">運行日指定:</label>
                            <select id="pdf-target-date-select" name="target_date" data-auto-submit
                                class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                                <option value="all" {{ $center->targetDate === null ? 'selected' : '' }}>全日 / 回次標準</option>
                                @foreach($center->timetables as $tt)
                                    @if($tt->target_date)
                                        @php $dVal = $tt->target_date->toDateString(); @endphp
                                        <option value="{{ $dVal }}" {{ $center->targetDate === $dVal ? 'selected' : '' }}>
                                            {{ $tt->name }}（{{ $tt->target_date->format('m/d') }}）
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        <!-- タブ1: 最新PDF出力カタログ -->
        <section id="tab-panel-catalog" class="space-y-3 {{ $center->activeTab === 'catalog' ? '' : 'hidden' }}" role="tabpanel" aria-labelledby="tab-btn-catalog">
            @include('pdf_reports.partials.catalog-table', ['center' => $center])
        </section>

        <!-- タブ2: 確定スナップショット履歴 -->
        <section id="tab-panel-snapshots" class="space-y-3 {{ $center->activeTab === 'snapshots' ? '' : 'hidden' }}" role="tabpanel" aria-labelledby="tab-btn-snapshots">
            @include('pdf_reports.partials.snapshots-table', ['center' => $center])
        </section>

    </div>

    <!-- モーダル群 -->
    @include('pdf_reports.partials.detail-modal')
    @if($center->canCreateSnapshot)
        @include('pdf_reports.partials.create-snapshot-modal', ['center' => $center])
        @include('pdf_reports.partials.bulk-snapshot-modal', ['center' => $center])
        @include('pdf_reports.partials.edit-snapshot-modal', ['center' => $center])
    @endif

    @vite(['resources/js/pdf-reports.js'])
</x-layouts.app>
