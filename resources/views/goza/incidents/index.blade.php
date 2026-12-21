@php
    $editionQuery = $edition ? ['festival_edition_id' => $edition->id] : [];
    $sectionTabs = [
        ['key' => 'goza-checkin', 'label' => '当日受付・集金', 'icon' => '🧾', 'url' => route('goza.checkin.index', $editionQuery)],
        ['key' => 'goza-incidents', 'label' => 'インシデント記録', 'icon' => '🚨', 'url' => route('goza.incidents.index', $editionQuery)],
    ];
    $day1Label = $dayLabels[1] ?? '1日目';
    $day2Label = $dayLabels[2] ?? '2日目';
@endphp
<x-layouts.app title="ござ市 現場インシデント記録">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            title="ござ市 現場インシデント・違反記録"
            icon="🚨"
            description="PDF②（備品貸出・返却）・PDF③（設営確認巡回）や開催中に発生した破損・未返却・ルール違反などの例外事案を、開催回次単位で一括管理します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">🎪 ござ市</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🚨 インシデント記録</span>
            </x-slot:breadcrumbs>

            @if($edition)
                <x-slot:badges>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-orange-800 border border-orange-200 whitespace-nowrap">
                        🗓️ {{ $edition->name }}
                    </span>
                </x-slot:badges>
            @endif

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('goza.settlement.index', $editionQuery)">
                    <span>📊</span>
                    <span>事後精算・評価へ</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <x-section-tabs :tabs="$sectionTabs" active="goza-incidents" label="当日運営セクション切り替え" />

        <x-ui.validation-errors title="入力内容をご確認ください" />

        @if(! $edition)
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-xs text-slate-500">
                開催回次が登録されていません。
            </div>
        @else
            <!-- 即時記録フォーム -->
            @can('create', App\Models\GozaIncident::class)
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
                        <span>➕</span>
                        <span>新規インシデント・ルール違反を記録</span>
                    </h2>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="text-slate-500 font-medium">定型入力:</span>
                        <button type="button" data-incident-preset data-preset-category="boundary_violation" data-preset-severity="warning"
                            data-preset-text="白線から通路側へのハミ出し陳列を確認したため、区画内へ収めるよう指導済み。"
                            class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 cursor-pointer">
                            越境・ハミ出し
                        </button>
                        <button type="button" data-incident-preset data-preset-category="noise_speaker" data-preset-severity="warning"
                            data-preset-text="拡声器・BGM音量が過大だったため音量調整を依頼し改善を確認。"
                            class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 cursor-pointer">
                            拡声器音量超過
                        </button>
                        <button type="button" data-incident-preset data-preset-category="safety_fire" data-preset-severity="warning"
                            data-preset-text="テントのウエイト固定または三方幕の養生不足を指摘し、即時補強を実施。"
                            class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 cursor-pointer">
                            ウエイト・養生不足
                        </button>
                        <button type="button" data-incident-preset data-preset-category="garbage_violation" data-preset-severity="info"
                            data-preset-text="指定外ゴミ袋の使用または分別不備を確認し、分別・持ち帰りを指導。"
                            class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 cursor-pointer">
                            ゴミ分別指導
                        </button>
                        <button type="button" data-incident-preset data-preset-category="equipment_damage" data-preset-severity="warning"
                            data-preset-text="貸出備品の破損・汚損または返却数量の不足を確認。事後対応メモを記録。"
                            class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200 cursor-pointer">
                            備品破損・紛失
                        </button>
                    </div>
                </div>
                <form id="gozaIncidentForm" method="POST" action="{{ route('goza.incidents.store') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 text-xs items-end">
                    @csrf
                    <input type="hidden" id="incEditionId" name="festival_edition_id" value="{{ $edition->id }}">
                    <div>
                        <label for="incDaySelect" class="block font-bold text-slate-700 mb-1">発生日区分</label>
                        <select id="incDaySelect" name="incident_day" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                            <option value="1">{{ $day1Label }}</option>
                            <option value="2">{{ $day2Label }}</option>
                            <option value="">その他・未指定</option>
                        </select>
                    </div>
                    <div>
                        <label for="incAppSelect" class="block font-bold text-slate-700 mb-1">対象出店者（任意）</label>
                        <select id="incAppSelect" name="goza_application_id" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                            <option value="">（全体・店舗特定なし）</option>
                            @foreach($applications as $app)
                            @php
                                $boothCodeLabel = $app->vendor_id !== null ? ($boothCodesByVendorId[(int) $app->vendor_id] ?? '') : '';
                            @endphp
                            <option value="{{ $app->id }}" {{ $selectedApplicationId === $app->id ? 'selected' : '' }}>
                                {{ $boothCodeLabel !== '' ? '['.$boothCodeLabel.'] ' : '' }}{{ $app->vendor?->name ?? '(名称未設定)' }} ({{ $app->application_code }})
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="incCategorySelect" class="block font-bold text-slate-700 mb-1">事象分類 <span class="text-red-500">*</span></label>
                        <select id="incCategorySelect" name="category" required class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                            @foreach($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="incSeveritySelect" class="block font-bold text-slate-700 mb-1">重要度 <span class="text-red-500">*</span></label>
                        <select id="incSeveritySelect" name="severity" required class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                            @foreach($severities as $sev)
                            <option value="{{ $sev->value }}">{{ $sev->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="incOccurredAt" class="block font-bold text-slate-700 mb-1">発生時刻（空欄=現在）</label>
                        <input type="datetime-local" id="incOccurredAt" name="occurred_at" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                    </div>
                    <div class="md:col-span-4">
                        <label for="incDescription" class="block font-bold text-slate-700 mb-1">発生状況・注意指導内容 <span class="text-red-500">*</span></label>
                        <input type="text" id="incDescription" name="description" required maxlength="2000"
                            placeholder="例: 白線から30cm道路側へはみ出して陳列していたため撤収指導し改善確認。"
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                    </div>
                    <div>
                        <button type="submit" id="incSubmitBtn" class="w-full px-4 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                            🚨 インシデントを記録
                        </button>
                    </div>
                </form>
            </div>
            @endcan

            <!-- インシデント一覧テーブル -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-bold text-slate-700">📋 記録一覧（<span id="incidentTotalCount">{{ $incidents->count() }}</span>件）</span>
                    <div class="flex items-center gap-1" id="incidentDayFilters">
                        <button type="button" data-incident-day-filter=""
                            class="px-2 py-0.5 rounded-md border text-[11px] font-bold bg-indigo-600 text-white border-indigo-600 cursor-pointer">すべて</button>
                        <button type="button" data-incident-day-filter="1"
                            class="px-2 py-0.5 rounded-md border text-[11px] font-bold bg-white text-slate-700 border-slate-300 hover:bg-slate-100 cursor-pointer">1日目</button>
                        <button type="button" data-incident-day-filter="2"
                            class="px-2 py-0.5 rounded-md border text-[11px] font-bold bg-white text-slate-700 border-slate-300 hover:bg-slate-100 cursor-pointer">2日目</button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                                <th class="py-2.5 px-3 whitespace-nowrap">発生日</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">発生日時</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">重要度</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">分類</th>
                                <th class="py-2.5 px-3">対象出店者</th>
                                <th class="py-2.5 px-3">状況・対応内容</th>
                                <th class="py-2.5 px-3 whitespace-nowrap">記録者</th>
                                <th class="py-2.5 px-3 text-right whitespace-nowrap">操作</th>
                            </tr>
                        </thead>
                        <tbody id="incidentListBody" class="divide-y divide-slate-100">
                            @foreach($incidents as $incident)
                            <tr data-incident-row data-incident-id="{{ $incident->id }}" data-incident-day="{{ $incident->incident_day ?? '' }}" class="hover:bg-slate-50/60 transition">
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border border-slate-200 bg-slate-50 text-slate-700">
                                        {{ $incident->incident_day_label }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                    {{ $incident->occurred_at?->format('m/d H:i') ?? '—' }}
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold border {{ $incident->severity_enum->badgeClasses() }}">
                                        {{ $incident->severity_enum->label() }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 font-bold text-slate-700 whitespace-nowrap">
                                    {{ $incident->category_enum->label() }}
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    @if($incident->application)
                                    <span class="font-bold text-slate-900">{{ $incident->application->vendor?->name ?? '(名称未設定)' }}</span>
                                    <span class="text-[10px] font-mono text-slate-500 ml-1">{{ $incident->application->application_code }}</span>
                                    @else
                                    <span class="text-slate-400">全体事象</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-800 max-w-md">
                                    {{ $incident->description }}
                                </td>
                                <td class="py-2.5 px-3 text-[11px] text-slate-500 whitespace-nowrap">
                                    {{ $incident->reporter?->name ?? '—' }}
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    @can('delete', $incident)
                                    <button type="button"
                                        data-action="delete-incident"
                                        data-delete-url="{{ route('goza.incidents.destroy', $incident) }}"
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                        <span>🗑️</span>
                                        <span>削除</span>
                                    </button>
                                    @endcan
                                </td>
                            </tr>
                            @endforeach

                            <tr id="incidentEmptyRow" class="{{ $incidents->isEmpty() ? '' : 'hidden' }}">
                                <td colspan="8" class="py-8 text-center text-slate-400">この開催回次のインシデント記録はありません。</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    @vite(['resources/js/goza-incidents.js'])
</x-layouts.app>
