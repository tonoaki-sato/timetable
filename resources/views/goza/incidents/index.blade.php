<x-layouts.app :title="$timetable->name . ' 現場インシデント記録'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー -->
        <x-page-header
            :title="$timetable->name . ' ござ市 現場インシデント・違反記録'"
            icon="🚨"
            description="越境・ハミ出し・拡声器・ゴミ排出違反・私有地荷置き・備品破損などを即座に記録します。">
            <x-slot:breadcrumbs>
                <a href="{{ route('timetables.show', $timetable) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📅</span>
                    <span>{{ $timetable->name }}</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🚨 インシデント記録</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('timetables.goza.checkin.index', $timetable)">
                    <span>📋</span>
                    <span>本陣受付へ</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('goza.settlement.index')">
                    <span>📊</span>
                    <span>事後精算・評価へ</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <x-timetable-context-bar :timetable="$timetable" active="goza-incidents" />

        <x-ui.validation-errors title="入力内容をご確認ください" />

        <!-- 即時記録フォーム -->
        @can('create', App\Models\GozaIncident::class)
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
                <h2 class="text-xs font-bold text-slate-800 flex items-center space-x-1.5">
                    <span>➕</span>
                    <span>新規インシデント・ルール違反を記録</span>
                </h2>
                <form method="POST" action="{{ route('timetables.goza.incidents.store', $timetable) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs items-end">
                    @csrf
                    <div>
                        <label for="incAppSelect" class="block font-bold text-slate-700 mb-1">対象出店者（任意）</label>
                        <select id="incAppSelect" name="goza_application_id" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                            <option value="">（全体・店舗特定なし）</option>
                            @foreach($applications as $app)
                                <option value="{{ $app->id }}">{{ $app->application_code }}: {{ $app->vendor?->name ?? '(名称未設定)' }}</option>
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
                    <div class="md:col-span-3">
                        <label for="incDescription" class="block font-bold text-slate-700 mb-1">発生状況・注意指導内容 <span class="text-red-500">*</span></label>
                        <input type="text" id="incDescription" name="description" required maxlength="2000"
                            placeholder="例: 白線から30cm道路側へはみ出して陳列していたため撤収指導し改善確認。"
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                            🚨 インシデントを記録
                        </button>
                    </div>
                </form>
            </div>
        @endcan

        <!-- インシデント一覧テーブル -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-700">📋 記録一覧（{{ $incidents->count() }}件）</span>
                <span class="text-[11px] text-slate-500">事後評価・年度振り返りへ自動引き継ぎされます</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold">
                            <th class="py-2.5 px-3 whitespace-nowrap">発生日時</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">重要度</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">分類</th>
                            <th class="py-2.5 px-3">対象出店者</th>
                            <th class="py-2.5 px-3">状況・対応内容</th>
                            <th class="py-2.5 px-3 whitespace-nowrap">記録者</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($incidents as $incident)
                            <tr class="hover:bg-slate-50/60 transition">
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
                                        <form method="POST" action="{{ route('timetables.goza.incidents.destroy', [$timetable, $incident]) }}" class="inline"
                                            data-confirm="このインシデント記録を削除しますか？">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                                <span>🗑️</span>
                                                <span>削除</span>
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">この運行日のインシデント記録はありません。</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
