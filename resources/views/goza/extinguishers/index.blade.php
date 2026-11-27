<x-layouts.app :title="$timetable->name . ' 消火器算定・配置チェック'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            :title="$timetable->name . ' 消火器算定・配置チェック'"
            icon="🧯"
            description="4ルールによる消火器必要本数算定と相性NG・三方幕・手洗い例外などの配置制約を検証します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('timetables.index') }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>⏱️</span>
                    <span>運行情報一覧</span>
                </a>
                <span class="text-slate-300">/</span>
                <a href="{{ route('timetables.show', $timetable) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📅</span>
                    <span>{{ $timetable->name }}</span>
                </a>
                <span class="text-slate-300">/</span>
                <a href="{{ route('timetables.layouts.booths', $timetable) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📋</span>
                    <span>配置一覧</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🧯 消火器算定・チェック</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('timetables.goza.reports.fire-department-pdf', $timetable)" target="_blank">
                    <span>🚒</span>
                    <span>消防署提出PDF</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('timetables.goza.reports.health-center-pdf', $timetable)" target="_blank">
                    <span>🩺</span>
                    <span>保健所食品明細PDF</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('timetables.layouts.booths', $timetable)">
                    <span>📋</span>
                    <span>配置一覧へ</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('timetables.site-maps.editor', $timetable)">
                    <span>🎨</span>
                    <span>白地図エディタ</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <!-- 運行日コンテキストバー -->
        <x-timetable-context-bar :timetable="$timetable" active="goza-extinguishers" />

        <x-ui.validation-errors title="操作内容をご確認ください" />

        <!-- 運用ルール案内バナー -->
        <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-xs text-amber-950 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="space-y-1">
                <div class="font-bold flex items-center space-x-1.5">
                    <span>🔥</span>
                    <span>消火器算定4ルール ＆ 設営巡回持参配布ルール</span>
                </div>
                <p class="text-[11px] text-amber-900 leading-relaxed">
                    ①火気なし・電気調理のみ（かき氷等）は除外 ／ ②商店街自店前出店は自店消火器利用のため除外 ／ ③単独火気ブースは1本 ／ ④隣接火気ブースは2店舗で1本共用。
                    <strong class="underline">※朝9時受付では渡さず、10:00〜11:00の設営確認時に実行委員が対象ブースへ直接持参配布し、17:00以降に回収します。</strong>
                </p>
            </div>
            @can('create', App\Models\GozaExtinguisherAllocation::class)
                <form method="POST" action="{{ route('timetables.goza.extinguishers.recalculate', $timetable) }}" class="shrink-0"
                    data-confirm="{{ $allocations->isNotEmpty() ? '現在の消火器割当をリセットし、最新のブース配置から4ルールで再算定しますか？（手動ペア設定は上書きされます）' : '最新のブース配置から4ルールで消火器必要本数を自動算定しますか？' }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold text-xs shadow-2xs transition cursor-pointer flex items-center space-x-1.5 whitespace-nowrap">
                        <span>🧮</span>
                        <span>4ルールで自動算定（再生成）</span>
                    </button>
                </form>
            @endcan
        </div>

        <!-- KPI サマリーカード -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>必要消火器 合計</span>
                    <span class="text-base">🧯</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1">
                    <span class="text-2xl font-bold font-mono text-red-700">{{ $summary['total_extinguishers'] }}</span>
                    <span class="text-xs text-slate-500">本</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">設営巡回時にブースへ持参配布</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>隣接共用（2店舗で1本）</span>
                    <span class="text-base">🤝</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1">
                    <span class="text-2xl font-bold font-mono text-indigo-700">{{ $summary['shared_pair_count'] }}</span>
                    <span class="text-xs text-slate-500">組</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">2ブース隣接による本数圧縮</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>単独配置（1ブース1本）</span>
                    <span class="text-base">📍</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1">
                    <span class="text-2xl font-bold font-mono text-slate-800">{{ $summary['single_count'] }}</span>
                    <span class="text-xs text-slate-500">本</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">隣接する対象ブースがない区画</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>火気対象 ／ 対象外</span>
                    <span class="text-base">🔥</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5">
                    <span class="text-2xl font-bold font-mono text-orange-700">{{ $summary['target_booth_count'] }}</span>
                    <span class="text-xs text-slate-400">/ 除外 {{ $summary['excluded_count'] }}件</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">電気調理・自店前は自動除外</div>
            </div>
        </div>

        <!-- 配置制約チェック結果パネル -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
            <!-- 左: 相性NG & 三方幕不足警告 -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>⚠️</span>
                        <span>配置制約アラート（相性NG・三方幕不足）</span>
                    </h2>
                    <span class="text-[11px] font-mono font-bold {{ ($validation['summary']['avoid_count'] + $validation['summary']['screen_warning_count']) > 0 ? 'text-red-700' : 'text-emerald-700' }}">
                        警告 {{ $validation['summary']['avoid_count'] + $validation['summary']['screen_warning_count'] }} 件
                    </span>
                </div>

                @if(empty($validation['avoid_warnings']) && empty($validation['screen_warnings']))
                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-xs text-emerald-800 font-medium">
                        ✓ 相性NGの近接配置および三方幕不足の屋外調理ブースはありません。
                    </div>
                @else
                    <div class="space-y-2 max-h-60 overflow-y-auto">
                        @foreach($validation['avoid_warnings'] as $warn)
                            <div class="p-2.5 bg-red-50 border border-red-200 rounded-lg text-xs space-y-0.5">
                                <div class="font-bold text-red-900 flex items-center justify-between">
                                    <span>🚫 相性NG近接警告: [{{ $warn['first_item']->code }}] {{ $warn['first_name'] }} × [{{ $warn['second_item']->code }}] {{ $warn['second_name'] }}</span>
                                </div>
                                <div class="text-[11px] text-red-700">
                                    {{ $warn['proximity_reason'] }}
                                    @if($warn['relation_reason'])
                                        ／ 理由: {{ $warn['relation_reason'] }}
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        @foreach($validation['screen_warnings'] as $screenWarn)
                            <div class="p-2.5 bg-amber-50 border border-amber-200 rounded-lg text-xs space-y-0.5">
                                <div class="font-bold text-amber-900">
                                    ⛺ 三方幕未確保: [{{ $screenWarn['item']->code }}] {{ $screenWarn['item']->presenter()->displayName() }}
                                </div>
                                <div class="text-[11px] text-amber-800">{{ $screenWarn['reason'] }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 右: 隣接希望・沿道配慮・店内手洗い例外ガイド -->
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🧭</span>
                        <span>隣接希望・沿道自店前・店内手洗い例外</span>
                    </h2>
                    <span class="text-[11px] font-mono text-slate-500">
                        店内手洗い {{ $validation['summary']['in_store_handwash_count'] }}件
                    </span>
                </div>

                <div class="space-y-2 max-h-60 overflow-y-auto text-xs">
                    @forelse($validation['prefer_adjacent_guides'] as $guide)
                        <div class="p-2 rounded-lg border {{ $guide['is_satisfied'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-sky-50 border-sky-200 text-sky-900' }}">
                            <span class="font-bold">
                                {{ $guide['is_satisfied'] ? '✓ 隣接達成' : 'ℹ️ 隣接希望あり' }}:
                                {{ $guide['first_name'] }} ＆ {{ $guide['second_name'] }}
                            </span>
                            <span class="text-[11px] ml-1">
                                （[{{ $guide['first_item']->code }}] vs [{{ $guide['second_items']->pluck('code')->implode(', ') }}]）
                            </span>
                        </div>
                    @empty
                    @endforelse

                    @forelse($validation['roadside_guides'] as $roadside)
                        <div class="p-2 rounded-lg border bg-slate-50 border-slate-200 text-slate-700">
                            <span class="font-bold">🏪 [{{ $roadside['item']->code }}] {{ $roadside['item']->presenter()->displayName() }}</span>
                            <div class="text-[11px] text-slate-600 mt-0.5">
                                @if($roadside['is_own_storefront'])
                                    <span class="px-1.5 py-0.2 bg-indigo-100 text-indigo-800 rounded font-bold mr-1">自店前</span>
                                @endif
                                @if($roadside['roadside_landmark'])
                                    <span>目安: {{ $roadside['roadside_landmark'] }}</span>
                                @endif
                                @if($roadside['consultation_memo'])
                                    <span class="ml-1">相談メモ: {{ $roadside['consultation_memo'] }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                    @endforelse

                    @if(!empty($validation['in_store_handwash_items']))
                        <div class="p-2 rounded-lg border bg-emerald-50 border-emerald-200 text-emerald-900">
                            <div class="font-bold">🚰 店内手洗い対応（20m円チェック例外）</div>
                            <div class="text-[11px] mt-0.5">
                                @foreach($validation['in_store_handwash_items'] as $hwItem)
                                    <span class="inline-block font-mono bg-white border border-emerald-300 rounded px-1.5 py-0.2 mr-1 mb-0.5">{{ $hwItem->code }} {{ $hwItem->presenter()->displayName() }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(empty($validation['prefer_adjacent_guides']) && empty($validation['roadside_guides']) && empty($validation['in_store_handwash_items']))
                        <p class="text-slate-400 text-[11px]">隣接希望・沿道配慮・店内手洗い例外の対象ブースは登録されていません。</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- 消火器配布割当一覧テーブル -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <span class="font-bold text-slate-700 flex items-center space-x-1.5">
                    <span>🧯</span>
                    <span>消火器配布計画一覧（全{{ $allocations->count() }}本）</span>
                </span>
                <span class="text-[11px] text-slate-500">
                    設営確認（10:00〜11:00）での持参配布および17:00以降回収の対象リスト
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                            <th class="py-2.5 px-3 whitespace-nowrap">消火器番号</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">配置方式</th>
                            <th class="py-2.5 px-3">対象ブース（コード・出店者・エリア）</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">配布ステータス</th>
                            <th class="py-2.5 px-3">設置場所・引渡メモ</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($allocations as $allocation)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-2.5 px-3 font-mono font-bold whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-red-50 text-red-800 border border-red-200">
                                        {{ $allocation->extinguisher_code }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold border {{ $allocation->allocation_type === 'shared_pair' ? 'bg-indigo-50 text-indigo-800 border-indigo-200' : 'bg-slate-100 text-slate-700 border-slate-300' }}">
                                        {{ $allocation->allocation_type_enum->label() }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="space-y-1">
                                        @forelse($allocation->layoutItems as $item)
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-mono text-[11px] font-bold px-1.5 py-0.2 rounded bg-slate-100 border border-slate-300 text-slate-800">
                                                    {{ $item->code }}
                                                </span>
                                                <span class="font-bold text-slate-800">{{ $item->presenter()->displayName() }}</span>
                                                <span class="text-[11px] text-slate-500">({{ $item->area?->name ?? '通り' }})</span>
                                            </div>
                                        @empty
                                            <span class="text-slate-400">（紐づくブースなし）</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold border {{ $allocation->distribution_status_enum->badgeClasses() }}">
                                        {{ $allocation->distribution_status_enum->label() }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-slate-600 text-[11px] max-w-xs">
                                    {{ $allocation->notes ?: '—' }}
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                                    @can('update', $allocation)
                                        <button type="button"
                                            data-action="open-extinguisher-notes-modal"
                                            data-code="{{ $allocation->extinguisher_code }}"
                                            data-notes="{{ $allocation->notes ?? '' }}"
                                            data-update-url="{{ route('timetables.goza.extinguishers.update', [$timetable, $allocation]) }}"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                            <span>✏️</span>
                                            <span>メモ編集</span>
                                        </button>

                                        @if($allocation->allocation_type === 'shared_pair' && $allocation->layoutItems->count() > 1)
                                            <form method="POST" action="{{ route('timetables.goza.extinguishers.split', [$timetable, $allocation]) }}" class="inline"
                                                data-confirm="{{ $allocation->extinguisher_code }} の共用を解除し、各ブースへ1本ずつ単独配置へ分割しますか？">
                                                @csrf
                                                <button type="submit"
                                                    class="inline-flex items-center space-x-1 px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg text-xs font-bold transition cursor-pointer">
                                                    <span>✂️</span>
                                                    <span>単独へ分割</span>
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                    消火器割当がまだ生成されていません。上部の「4ルールで自動算定（再生成）」ボタンを押して算出してください。
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 手動ペアリング（2店舗共用設定） -->
        @can('create', App\Models\GozaExtinguisherAllocation::class)
            @if($eligibleItems->count() >= 2)
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>🤝</span>
                        <span>手動ペア設定（通路またぎ・コーナー等の隣接2店舗で1本共用）</span>
                    </h2>
                    <form method="POST" action="{{ route('timetables.goza.extinguishers.pair', $timetable) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end text-xs">
                        @csrf
                        <div>
                            <label for="pairFirstItem" class="block font-bold text-slate-700 mb-1">火気ブース 1</label>
                            <select id="pairFirstItem" name="first_item_id" required class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                                <option value="">選択してください</option>
                                @foreach($eligibleItems as $item)
                                    <option value="{{ $item->id }}">
                                        [{{ $item->code }}] {{ $item->presenter()->displayName() }} ({{ $item->area?->name ?? '通り' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="pairSecondItem" class="block font-bold text-slate-700 mb-1">火気ブース 2</label>
                            <select id="pairSecondItem" name="second_item_id" required class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                                <option value="">選択してください</option>
                                @foreach($eligibleItems as $item)
                                    <option value="{{ $item->id }}">
                                        [{{ $item->code }}] {{ $item->presenter()->displayName() }} ({{ $item->area?->name ?? '通り' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="pairNotes" class="block font-bold text-slate-700 mb-1">共用配置メモ</label>
                            <input id="pairNotes" type="text" name="notes" maxlength="1000" placeholder="例: 両ブース中間通路側へ設置"
                                class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                        </div>
                        <div>
                            <button type="submit" class="w-full px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                                🤝 2ブースを1本で共用設定
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        @endcan

        <!-- 算定対象外ブース一覧 -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-700 flex items-center space-x-1.5">
                    <span>➖</span>
                    <span>消火器配布対象外ブース（{{ count($excludedItems) }}件）</span>
                </span>
                <span class="text-[11px] text-slate-500">電気調理機器（かき氷等）・火気なし・自店前除外分</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/60 border-b border-slate-200 text-slate-500 font-semibold">
                            <th class="py-2 px-3">コード</th>
                            <th class="py-2 px-3">ブース名・出店者</th>
                            <th class="py-2 px-3">所属エリア</th>
                            <th class="py-2 px-3">除外理由</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($excludedItems as $ex)
                            <tr class="text-slate-600">
                                <td class="py-2 px-3 font-mono font-bold text-slate-700">{{ $ex['item']->code }}</td>
                                <td class="py-2 px-3 font-bold text-slate-800">{{ $ex['item']->presenter()->displayName() }}</td>
                                <td class="py-2 px-3 text-[11px]">{{ $ex['item']->area?->name ?? '通り' }}</td>
                                <td class="py-2 px-3">
                                    <span class="px-2 py-0.5 rounded text-[11px] bg-slate-100 border border-slate-200 text-slate-700">
                                        {{ $ex['reason'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400">対象外ブースはありません。</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 消火器メモ編集モーダル -->
        <div id="extinguisherNotesModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="extModalTitle">
            <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-xl space-y-4 border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                    <h3 id="extModalTitle" class="text-base font-bold text-slate-900 flex items-center space-x-1.5">
                        <span>✏️</span>
                        <span>消火器設置メモ編集</span>
                        <span id="extModalCodeBadge" class="font-mono text-red-700 text-sm"></span>
                    </h3>
                    <button type="button" id="extModalCloseBtn" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">✕</button>
                </div>
                <form id="extinguisherNotesForm" method="POST" action="" class="space-y-3 text-xs">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="extModalNotesInput" class="block font-bold text-slate-700 mb-1">設置場所・設営巡回時引渡メモ</label>
                        <textarea id="extModalNotesInput" name="notes" rows="3" maxlength="1000"
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:bg-white focus:ring-1 focus:ring-indigo-500"
                            placeholder="例: A05とA06の境界支柱下に設置"></textarea>
                    </div>
                    <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-200">
                        <button type="button" id="extModalCancelBtn" class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-bold transition cursor-pointer">
                            キャンセル
                        </button>
                        <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                            💾 メモを保存
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @vite(['resources/js/goza-extinguishers.js'])
</x-layouts.app>
