<x-layouts.app title="来場者マップ管理">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

    <x-page-header
        title="来場者向けマップ一覧"
        icon="🗾"
        description="開催回次ごとの宿場まつり来場者向け配布マップを編集・仕上がり確認・PDF出力します。">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">🎪 ござ市・会場</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">🗾 来場者マップ</span>
        </x-slot:breadcrumbs>

        @if($selectedEdition)
            <x-slot:badges>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200 whitespace-nowrap">
                    🗓️ {{ $selectedEdition->name }}
                </span>
            </x-slot:badges>
        @endif

        <x-slot:actions>
            @if($selectedEdition)
                @can('create', App\Models\VisitorMap::class)
                    <x-ui.button
                        variant="header-action"
                        id="btn-open-create-visitor-map"
                        data-store-url="{{ route('visitor-maps.store') }}">
                        <span>➕</span>
                        <span>新規マップ作成</span>
                    </x-ui.button>
                @endcan
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-ui.validation-errors title="入力内容を確認してください" />

    @if(! $selectedEdition)
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs">
            <x-ui.empty-state
                icon="🗓️"
                title="開催回次が登録されていません。"
                description="先に開催回次管理から開催年次を登録してください。">
                <x-slot:action>
                    <x-ui.button variant="primary" :href="route('festival-editions.index')">
                        開催回次管理へ
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        </div>
    @else
    <!-- 絞り込みフィルターバー（対象開催回次は上部グローバルコンテキストバーで切替） -->
    <form method="GET" action="{{ route('visitor-maps.index') }}"
        class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 shadow-2xs flex flex-wrap items-center justify-between gap-3 text-xs">
        <input type="hidden" name="festival_edition_id" value="{{ $selectedEdition->id }}">

        <div class="flex flex-wrap items-center gap-2">
            <label for="filter-status" class="flex items-center gap-1.5 font-semibold text-slate-700">
                <span>ステータス:</span>
                <select name="status" id="filter-status" data-auto-submit
                    class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                    <option value="">すべて</option>
                    @foreach($statuses as $statusEnum)
                        <option value="{{ $statusEnum->value }}" @selected($selectedStatus === $statusEnum->value)>
                            {{ $statusEnum->label() }}
                        </option>
                    @endforeach
                </select>
            </label>

            @if($selectedStatus !== null)
                <a href="{{ route('visitor-maps.index', ['festival_edition_id' => $selectedEdition->id]) }}"
                    class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                    絞り込み解除
                </a>
            @endif
        </div>

        <div class="text-slate-500 font-mono">
            表示件数: <span class="font-bold text-slate-800">{{ $totalMapsCount }}件</span>
        </div>
    </form>

    <!-- KPI サマリーカード (3枚) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-2xs flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold text-slate-500">登録マップ版数</div>
                <div class="text-xl font-extrabold text-slate-900 mt-0.5 font-mono">{{ $totalMapsCount }}版</div>
            </div>
            <span class="text-2xl">🗺️</span>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-2xs flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold text-slate-500">公開確定済み</div>
                <div class="text-xl font-extrabold text-emerald-700 mt-0.5 font-mono">{{ $publishedMapsCount }}版</div>
            </div>
            <span class="text-2xl">✅</span>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-2xs flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold text-slate-500">掲載スポット累計</div>
                <div class="text-xl font-extrabold text-indigo-700 mt-0.5 font-mono">{{ $totalSpotsCount }}件</div>
            </div>
            <span class="text-2xl">📍</span>
        </div>
    </div>

    <!-- 来場者マップ一覧テーブル -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                <span>📋</span>
                <span>マップ版一覧</span>
            </h2>
            <span class="text-[11px] text-slate-500">※前日・当日の急な変更は「複製」でバックアップを取ってから編集できます</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">マップタイトル / 参照元日程</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">ステータス</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">用紙 / レイアウト / 意匠</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">ベースマップ・キャラ</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-right">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($visitorMaps as $map)
                        @php
                            $presenter = $map->presenter();
                            $payloadJson = json_encode($presenter->toModalPayload(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                        @endphp
                        <tr data-visitor-map-id="{{ $map->id }}" class="hover:bg-slate-50/80 transition">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 text-sm">
                                    <a href="{{ route('visitor-maps.editor', $map) }}" class="hover:text-indigo-600 hover:underline">
                                        {{ $map->title }}
                                    </a>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-2">
                                    <span>{{ $map->festivalEdition?->name }}</span>
                                    @if($map->sourceTimetable)
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-semibold">
                                            参照: {{ $map->sourceTimetable->name }} ({{ $map->sourceTimetable->target_date?->format('Y-m-d') }})
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] border {{ $presenter->statusBadgeClasses() }}">
                                    {{ $presenter->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $presenter->paperSizeLabel() }} / {{ $presenter->layoutLabel() }}</div>
                                <div class="text-[11px] text-slate-500">{{ $presenter->themeStyleLabel() }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-semibold text-slate-700">{{ $presenter->baseMapSourceLabel() }}</div>
                                <div class="text-[11px] text-slate-500">{{ $presenter->mascotSummaryLabel() }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                    <a href="{{ route('visitor-maps.editor', $map) }}"
                                        class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold transition">
                                        🎨 編集
                                    </a>
                                    <a href="{{ route('visitor-maps.preview', $map) }}"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-300 transition">
                                        👁️ 仕上がり確認
                                    </a>
                                    <a href="{{ route('visitor-maps.pdf', $map) }}"
                                        class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold border border-amber-300 transition">
                                        📥 PDF出力
                                    </a>
                                    @can('create', App\Models\VisitorMap::class)
                                        <form method="POST" action="{{ route('visitor-maps.clone', $map) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="px-2 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-700 font-semibold border border-slate-300 transition cursor-pointer">
                                                📋 複製
                                            </button>
                                        </form>
                                    @endcan
                                    @can('update', $map)
                                        <button type="button"
                                            class="btn-edit-visitor-map px-2 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-700 font-semibold border border-slate-300 transition cursor-pointer"
                                            data-map="{{ $payloadJson }}">
                                            ⚙️ 設定
                                        </button>
                                    @endcan
                                    @can('delete', $map)
                                        <form method="POST" action="{{ route('visitor-maps.destroy', $map) }}" class="inline js-confirm-delete-map">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-semibold border border-red-200 transition cursor-pointer">
                                                🗑️ 削除
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                登録されている来場者向けマップはありません。「➕ 新規マップ作成」から作成してください。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

<!-- 新規作成・基本設定モーダル -->
<div id="modal-visitor-map-form" class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true">
    <div class="min-h-full flex items-center justify-center">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <h3 id="modal-visitor-map-title" class="font-bold text-sm text-slate-900">新規来場者マップ作成</h3>
                <button type="button" class="js-close-visitor-map-modal text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">✕</button>
            </div>
            <form id="form-visitor-map" method="POST" action="{{ route('visitor-maps.store') }}" class="text-xs">
                @csrf
                <input type="hidden" name="_method" id="form-visitor-map-method" value="POST">

                <div class="p-5 space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <div>
                            <label for="field-festival-edition-id" class="block text-[11px] font-bold text-slate-700 mb-1">
                                開催回次 <span class="text-red-500">*</span>
                            </label>
                            <select name="festival_edition_id" id="field-festival-edition-id" required
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed transition cursor-pointer">
                                @foreach($editions as $edition)
                                    <option value="{{ $edition->id }}" @selected($selectedEditionId === $edition->id)>
                                        {{ $edition->name }} ({{ $edition->year }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div id="field-populate-masters-group" class="pb-0.5">
                            <label for="field-populate-from-masters" class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-indigo-50/70 border border-indigo-200 text-[11px] font-bold text-indigo-900 cursor-pointer">
                                <input type="hidden" name="populate_from_masters" value="0">
                                <input type="checkbox" name="populate_from_masters" id="field-populate-from-masters" value="1" checked
                                    class="h-3.5 w-3.5 rounded border border-indigo-400 accent-indigo-600 cursor-pointer">
                                <span>ブース・設備マスター／白地図から初期スポットを取込</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="field-title" class="block text-[11px] font-bold text-slate-700 mb-1">
                            マップタイトル <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="title" id="field-title" required maxlength="120"
                            placeholder="例: 第34回 保土ケ谷宿場まつり 来場者ガイドマップ"
                            class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                    </div>

                    <div>
                        <label for="field-subtitle" class="block text-[11px] font-bold text-slate-700 mb-1">サブタイトル / 開催日時案内</label>
                        <input type="text" name="subtitle" id="field-subtitle" maxlength="200"
                            value="2026年10月11日(日)・12日(月・祝) 11:00〜17:00（通行止め 10:00〜18:00）"
                            class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2">
                        <div class="text-[11px] font-extrabold text-slate-600 flex items-center gap-1">
                            <span>🖨️</span>
                            <span>印刷・デザイン設定</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div>
                                <label for="field-status" class="block text-[11px] font-bold text-slate-700 mb-1">ステータス</label>
                                <select name="status" id="field-status"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                                    @foreach($statuses as $st)
                                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="field-paper-size" class="block text-[11px] font-bold text-slate-700 mb-1">用紙サイズ</label>
                                <select name="paper_size" id="field-paper-size"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                                    @foreach($paperSizes as $ps)
                                        <option value="{{ $ps->value }}">{{ $ps->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="field-layout-template" class="block text-[11px] font-bold text-slate-700 mb-1">印刷レイアウト</label>
                                <select name="layout_template" id="field-layout-template"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                                    @foreach($layouts as $lt)
                                        <option value="{{ $lt->value }}">{{ $lt->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="field-theme-style" class="block text-[11px] font-bold text-slate-700 mb-1">デザイン意匠</label>
                                <select name="theme_style" id="field-theme-style"
                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition cursor-pointer">
                                    @foreach($themeStyles as $ts)
                                        <option value="{{ $ts->value }}">{{ $ts->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="field-credit-text" class="block text-[11px] font-bold text-slate-700 mb-1">主催クレジット表記</label>
                            <input type="text" name="credit_text" id="field-credit-text" maxlength="150"
                                value="主催：保土ケ谷宿場まつり実行委員会・保土ケ谷駅西口商店街"
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                        </div>
                        <div>
                            <label for="field-footer-note" class="block text-[11px] font-bold text-slate-700 mb-1">右下フッター注記</label>
                            <input type="text" name="footer_note" id="field-footer-note" maxlength="255"
                                placeholder="例: ※内容は変更になる場合があります"
                                class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition">
                        </div>
                    </div>
                </div>

                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" class="js-close-visitor-map-modal px-3.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:bg-slate-100 transition cursor-pointer">
                        キャンセル
                    </button>
                    <button type="submit" id="btn-submit-visitor-map"
                        class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-xs transition cursor-pointer">
                        保存して作成
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@vite(['resources/js/visitor-maps.js'])
</x-layouts.app>
