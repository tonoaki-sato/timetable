<x-layouts.app :title="$timetable->name . ' 本陣受付（9:00〜）'">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

        <!-- ページヘッダー（重複ナビを排除し帳票出力のみ配置） -->
        <x-page-header
            :title="$timetable->name . ' 本陣受付・集金・備品引渡（9:00〜）'"
            icon="📋"
            description="当日出欠確認、2日分込み現金集金（未収時自動引継）、許可証/ゴミ袋支給、日別貸出備品引渡返却を行います。">
            <x-slot:breadcrumbs>
                <a href="{{ route('timetables.show', $timetable) }}" class="hover:text-indigo-600 transition flex items-center space-x-1 shrink-0">
                    <span>📅</span>
                    <span>{{ $timetable->name }}</span>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">📋 当日受付・集金</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                <x-ui.button variant="header-action" :href="route('timetables.goza.reports.permits-pdf', $timetable)" target="_blank">
                    <span>🪪</span>
                    <span>出店許可証一括PDF</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('timetables.goza.reports.reception-ledger-pdf', $timetable)" target="_blank">
                    <span>🖨️</span>
                    <span>受付集金台帳PDF</span>
                </x-ui.button>
                <x-ui.button variant="header-action" :href="route('timetables.goza.reports.reception-ledger-csv', $timetable)">
                    <span>📄</span>
                    <span>受付集金CSV</span>
                </x-ui.button>
            </x-slot:actions>
        </x-page-header>

        <!-- 運行日コンテキストバー -->
        <x-timetable-context-bar :timetable="$timetable" active="goza-checkin" />

        <x-ui.validation-errors title="入力内容をご確認ください" />

        <!-- 運用ルール案内バナー -->
        <div class="bg-sky-50 border border-sky-200 rounded-xl px-4 py-2.5 text-xs text-sky-950 space-y-1">
            <div class="font-bold">💡 当日受付ルール（2日分込み・1日目キャンセル救済・貸出備品毎夕返却）</div>
            <p class="text-[11px] text-sky-900">
                ①出店料・貸出料は2日分込みです。1日目集金・交付済の出店者は2日目に自動で「1日目済」と表示され二重請求を防止します。1日目欠席者は2日目も受付一覧に残り、初回出席時に集金・交付します。
                ②貸出備品は1日目終了時に全量一旦返却、2日目朝に再貸出します。③<strong>消火器は朝9時受付では渡さず、10:00〜11:00設営確認時に実行委員がブースへ持参配布</strong>します。
            </p>
        </div>

        <!-- KPI サマリーカード -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>受付済 ／ 待機 ／ 欠席</span>
                    <span class="text-base">👥</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1.5 font-mono">
                    <span data-kpi="checked_in" class="text-2xl font-bold text-emerald-700">{{ $summary['checked_in_count'] }}</span>
                    <span class="text-xs text-slate-500">/ 待 <span data-kpi="expected">{{ $summary['expected_count'] }}</span> / 休 <span data-kpi="absent">{{ $summary['absent_count'] }}</span></span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">確定申込全 <span data-kpi="approved">{{ $summary['approved_count'] }}</span> 件</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>本日 現金集金実績</span>
                    <span class="text-base">💴</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1 font-mono">
                    <span data-kpi="collected_today" class="text-2xl font-bold text-indigo-700">¥{{ number_format($summary['collected_today_amount']) }}</span>
                </div>
                <div data-kpi="unpaid_all" class="mt-1 text-[10px] {{ $summary['unpaid_all_count'] > 0 ? 'text-amber-700 font-bold' : 'text-emerald-700' }}">
                    申込横断 未集金残り {{ $summary['unpaid_all_count'] }} 件
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>追加ゴミ袋売上（本日）</span>
                    <span class="text-base">🛍️</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1 font-mono">
                    <span data-kpi="extra_bag_sales" class="text-2xl font-bold text-orange-700">¥{{ number_format($summary['extra_bag_sales_today_amount']) }}</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">45L: ¥{{ number_format($bagPrices['bag_45l_price']) }} ／ 70L: ¥{{ number_format($bagPrices['bag_70l_price']) }}</div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                    <span>本日 未返却備品（件数）</span>
                    <span class="text-base">📦</span>
                </div>
                <div class="mt-1 flex items-baseline space-x-1 font-mono">
                    <span data-kpi="unreturned_apps" class="text-2xl font-bold {{ $summary['unreturned_apps_count'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $summary['unreturned_apps_count'] }}</span>
                    <span class="text-xs text-slate-500">件</span>
                </div>
                <div class="mt-1 text-[10px] text-slate-500">当日引渡済 ＞ 当日返却済の店舗</div>
            </div>
        </div>

        <!-- ライブ検索・クイックフィルタバー -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs space-y-2.5 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex-1 min-w-[220px]">
                    <input type="text" id="checkinSearchInput" value="{{ $search }}" placeholder="コマ番号・出店者名・申込番号・出品内容で即時絞り込み..."
                        class="w-full bg-white border border-slate-300 rounded-lg py-1.5 px-3 text-slate-800 focus:ring-1 focus:ring-indigo-500">
                </div>
                <button type="button" id="checkinClearFilterBtn" class="hidden px-2.5 py-1.5 bg-white border border-slate-300 text-slate-600 rounded-lg hover:bg-slate-100 font-medium cursor-pointer">
                    クリア
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" data-checkin-filter="" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white border border-indigo-600 transition cursor-pointer">すべて</button>
                <button type="button" data-checkin-filter="expected" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">受付待ち</button>
                <button type="button" data-checkin-filter="checked_in" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">受付済</button>
                <button type="button" data-checkin-filter="unpaid" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">要集金</button>
                <button type="button" data-checkin-filter="unreturned" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">備品未返却</button>
                <button type="button" data-checkin-filter="absent" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer">当日欠席</button>
            </div>
        </div>

        <!-- 単一レスポンシブ受付台帳 -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
                <span class="font-bold text-slate-700">📋 当日受付対象（表示 <span id="checkinVisibleCount">{{ count($rows) }}</span> / 全 {{ count($rows) }} 件）</span>
                <span class="text-[11px] text-slate-500">{{ $timetable->target_date?->format('Y/m/d') }} {{ $timetable->name }}</span>
            </div>

            <!-- デスクトップ向けカラムヘッダー -->
            <div class="hidden md:grid md:grid-cols-12 md:gap-2 px-4 py-2 bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold text-xs">
                <div class="col-span-2">コマ / 申込番号</div>
                <div class="col-span-2">出店者・屋号</div>
                <div class="col-span-1">当日出欠</div>
                <div class="col-span-2">集金（2日分込み）</div>
                <div class="col-span-2">許可証 / 基本袋</div>
                <div class="col-span-1">貸出備品</div>
                <div class="col-span-2 text-right">操作</div>
            </div>

            <div id="checkinRowList"
                data-initial-search="{{ $search }}"
                data-initial-filter="{{ $filter }}"
                class="divide-y divide-slate-100">
                @forelse($rows as $row)
                    @php
                        /** @var App\Models\GozaApplication $app */
                        $app = $row['application'];
                        $ci = $row['checkin'];
                        $searchText = trim(implode(' ', [
                            implode(' ', $row['booth_codes']),
                            $app->application_code,
                            $app->vendor?->name ?? '',
                            $app->vendor?->contact_person ?? '',
                            $app->items_summary ?? '',
                        ]));
                        $needsQuickCheckin = $row['attendance_status'] !== 'checked_in'
                            || ! $row['paid_anywhere']
                            || ! $row['permit_anywhere']
                            || ! $row['bags_anywhere'];
                    @endphp
                    <article
                        data-checkin-row
                        data-application-id="{{ $app->id }}"
                        data-search="{{ $searchText }}"
                        data-attendance="{{ $row['attendance_status'] }}"
                        data-unpaid="{{ $row['paid_anywhere'] ? '0' : '1' }}"
                        data-unreturned="{{ $row['unreturned_qty'] > 0 ? '1' : '0' }}"
                        class="p-3 md:px-4 md:py-2.5 md:grid md:grid-cols-12 md:gap-2 md:items-center space-y-2.5 md:space-y-0 text-xs transition {{ $row['attendance_enum']->isAbsent() ? 'bg-slate-50/80 text-slate-500' : 'bg-white hover:bg-slate-50/60' }}">

                        <!-- コマ・申込番号 -->
                        <div class="md:col-span-2 font-mono flex md:block items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-1">
                                @foreach($row['booth_codes'] as $code)
                                    <span class="px-1.5 py-0.2 rounded font-bold bg-slate-100 border border-slate-300 text-slate-800">{{ $code }}</span>
                                @endforeach
                                @if(empty($row['booth_codes']))
                                    <span class="px-1.5 py-0.2 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10px]">未配置</span>
                                @endif
                            </div>
                            <div class="text-[10px] text-slate-500 md:mt-0.5">{{ $app->application_code }}</div>
                        </div>

                        <!-- 出店者・屋号 -->
                        <div class="md:col-span-2 min-w-0">
                            <div class="font-bold text-slate-900 text-sm md:text-xs truncate">{{ $app->vendor?->name ?? '(名称未設定)' }}</div>
                            <div class="text-[10px] text-slate-500 truncate">{{ $app->items_summary }}</div>
                        </div>

                        <!-- 当日出欠 -->
                        <div class="md:col-span-1">
                            <span data-role="attendance-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border {{ $row['attendance_enum']->badgeClasses() }}">
                                {{ $row['attendance_enum']->label() }}
                            </span>
                            <div data-role="checked-in-at" class="text-[10px] text-slate-400 font-mono mt-0.5 {{ $ci?->checked_in_at ? '' : 'hidden' }}">
                                {{ $ci?->checked_in_at ? $ci->checked_in_at->format('H:i').' 受付' : '' }}
                            </div>
                        </div>

                        <!-- 集金（2日分込み） -->
                        <div class="md:col-span-2">
                            @if($row['paid_other_day'])
                                <span data-role="payment-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    ✓ {{ $row['paid_other_day_label'] }}で集金済
                                </span>
                            @elseif($row['paid_today'])
                                <span data-role="payment-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    ✓ 本日集金済 (¥{{ number_format($ci->collected_amount) }})
                                </span>
                            @else
                                <span data-role="payment-badge" class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-red-50 text-red-800 border border-red-200">
                                    要集金 ¥{{ number_format($app->total_fee) }}
                                </span>
                            @endif
                            <div data-role="bag-sales" class="text-[10px] text-orange-700 font-mono mt-0.5 {{ ($ci?->extra_bag_sales_amount ?? 0) > 0 ? '' : 'hidden' }}">
                                {{ ($ci?->extra_bag_sales_amount ?? 0) > 0 ? '+ゴミ袋 ¥'.number_format($ci->extra_bag_sales_amount) : '' }}
                            </div>
                        </div>

                        <!-- 許可証 / 基本ゴミ袋 -->
                        <div class="md:col-span-2 text-[11px] space-y-0.5">
                            <div>
                                @if($row['permit_other_day'])
                                    <span data-role="permit-status" class="text-emerald-700 font-bold">✓ 許可証: {{ $row['permit_other_day_label'] }}済</span>
                                @elseif($row['permit_today'])
                                    <span data-role="permit-status" class="text-emerald-700 font-bold">✓ 許可証: 本日交付</span>
                                @else
                                    <span data-role="permit-status" class="text-amber-700 font-bold">□ 許可証: 未交付</span>
                                @endif
                            </div>
                            <div>
                                @if($row['bags_other_day'])
                                    <span data-role="bags-status" class="text-emerald-700 font-bold">✓ 袋45L×2: {{ $row['bags_other_day_label'] }}済</span>
                                @elseif($row['bags_today'])
                                    <span data-role="bags-status" class="text-emerald-700 font-bold">✓ 袋45L×2: 本日交付</span>
                                @else
                                    <span data-role="bags-status" class="text-amber-700 font-bold">□ 袋45L×2: 未交付</span>
                                @endif
                            </div>
                        </div>

                        <!-- 貸出備品 -->
                        <div class="md:col-span-1 text-[11px]" data-role="equip-summary">
                            @if($row['requested_equip_total'] === 0)
                                <span class="text-slate-400">貸出なし</span>
                            @else
                                <div class="font-mono">
                                    契約 {{ $row['requested_equip_total'] }} ／ 引渡 {{ $row['delivered_equip_total'] }} ／ 返却 {{ $row['returned_equip_total'] }}
                                </div>
                                @if($row['unreturned_qty'] > 0)
                                    <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] bg-red-50 text-red-700 border border-red-200 font-bold">
                                        未返却 {{ $row['unreturned_qty'] }}
                                    </span>
                                @elseif($row['delivered_equip_total'] > 0 && $row['unreturned_qty'] === 0)
                                    <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                                        本日返却完了
                                    </span>
                                @elseif($row['attendance_enum']->isAbsent())
                                    <span class="text-[10px] text-slate-400">欠席（引渡なし）</span>
                                @endif
                            @endif
                        </div>

                        <!-- 操作ボタン群 -->
                        <div class="md:col-span-2 flex flex-wrap md:justify-end items-center gap-1.5 pt-1 md:pt-0 border-t border-slate-100 md:border-t-0">
                            @can('update', App\Models\GozaDayCheckin::class)
                                <button type="button"
                                    data-action="quick-checkin"
                                    class="{{ $needsQuickCheckin ? '' : 'hidden' }} inline-flex items-center px-2.5 py-1.5 md:py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs">
                                    ⚡ 1タップ受付完了
                                </button>

                                <button type="button"
                                    data-action="open-checkin-modal"
                                    data-update-url="{{ route('timetables.goza.checkin.update', [$timetable, $app]) }}"
                                    data-app-code="{{ $app->application_code }}"
                                    data-vendor-name="{{ $app->vendor?->name ?? '(名称未設定)' }}"
                                    data-total-fee="{{ $app->total_fee }}"
                                    data-attendance-status="{{ $row['attendance_status'] }}"
                                    data-paid-other-day="{{ $row['paid_other_day'] ? '1' : '0' }}"
                                    data-paid-other-label="{{ $row['paid_other_day_label'] }}"
                                    data-paid-today="{{ $row['paid_today'] ? '1' : '0' }}"
                                    data-collected-amount="{{ $ci?->collected_amount ?? $app->total_fee }}"
                                    data-permit-other-day="{{ $row['permit_other_day'] ? '1' : '0' }}"
                                    data-permit-other-label="{{ $row['permit_other_day_label'] }}"
                                    data-permit-today="{{ $row['permit_today'] ? '1' : '0' }}"
                                    data-bags-other-day="{{ $row['bags_other_day'] ? '1' : '0' }}"
                                    data-bags-other-label="{{ $row['bags_other_day_label'] }}"
                                    data-bags-today="{{ $row['bags_today'] ? '1' : '0' }}"
                                    data-bag45-qty="{{ $ci?->extra_bag_45l_qty ?? 0 }}"
                                    data-bag70-qty="{{ $ci?->extra_bag_70l_qty ?? 0 }}"
                                    data-bag45-price="{{ $bagPrices['bag_45l_price'] }}"
                                    data-bag70-price="{{ $bagPrices['bag_70l_price'] }}"
                                    data-notes="{{ $ci?->notes ?? '' }}"
                                    class="inline-flex items-center space-x-1 px-2.5 py-1.5 md:py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                    <span>📝</span>
                                    <span>詳細</span>
                                </button>

                                @if($row['requested_equip_total'] > 0)
                                    <button type="button"
                                        data-action="quick-deliver-all"
                                        class="{{ $row['delivered_equip_total'] >= $row['requested_equip_total'] ? 'hidden' : '' }} inline-flex items-center px-2 py-1.5 md:py-1 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-[11px] font-bold transition cursor-pointer">
                                        📦 全数引渡
                                    </button>
                                    <button type="button"
                                        data-action="quick-return-all"
                                        class="{{ $row['unreturned_qty'] <= 0 ? 'hidden' : '' }} inline-flex items-center px-2 py-1.5 md:py-1 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-[11px] font-bold transition cursor-pointer">
                                        ↩ 全数返却
                                    </button>
                                    <button type="button"
                                        data-action="open-handover-modal"
                                        data-handover-url="{{ route('timetables.goza.checkin.handovers', [$timetable, $app]) }}"
                                        data-vendor-name="{{ $app->vendor?->name ?? '(名称未設定)' }}"
                                        data-app-code="{{ $app->application_code }}"
                                        data-handovers="{{ json_encode($row['handovers']) }}"
                                        class="inline-flex items-center space-x-1 px-2 py-1.5 md:py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                        <span>備品</span>
                                    </button>
                                @endif
                            @endcan

                            <a href="{{ route('timetables.goza.incidents.index', [$timetable, 'goza_application_id' => $app->id]) }}"
                                title="この店舗のインシデントを記録"
                                class="inline-flex items-center px-2 py-1.5 md:py-1 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg text-xs font-bold transition">
                                🚨
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="py-8 text-center text-xs text-slate-400">該当する確定出店申込がありません。</div>
                @endforelse

                <div id="checkinEmptyFiltered" class="hidden py-8 text-center text-xs text-slate-400">
                    検索・絞り込み条件に一致する店舗がありません。
                </div>
            </div>
        </div>

        <!-- 本陣受付・集金・支給モーダル -->
        <div id="gozaCheckinModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="bg-white rounded-2xl max-w-xl w-full p-5 shadow-xl space-y-4 border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                    <div>
                        <h3 class="text-base font-bold text-slate-900" id="checkinModalVendor">当日受付・集金</h3>
                        <div class="text-[11px] font-mono text-slate-500" id="checkinModalAppCode"></div>
                    </div>
                    <button type="button" class="btn-close-checkin-modal text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">✕</button>
                </div>
                <form id="gozaCheckinForm" method="POST" action="" class="space-y-3 text-xs">
                    <div>
                        <label for="checkinAttendanceSelect" class="block font-bold text-slate-700 mb-1">本日出欠ステータス</label>
                        <select id="checkinAttendanceSelect" name="attendance_status" class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 font-bold text-slate-800">
                            @foreach($attendanceStatuses as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 space-y-2">
                        <div class="font-bold text-slate-800">💴 現金集金（2日分込み）</div>
                        <div id="checkinPaidElsewhereNotice" class="hidden text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg p-2"></div>
                        <div id="checkinPaymentInputs" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-center">
                            <label class="flex items-center space-x-2 font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" id="checkinPaymentCompleted" name="payment_completed" value="1" class="rounded border-slate-300 text-indigo-600">
                                <span>本日現金集金完了</span>
                            </label>
                            <div>
                                <label for="checkinCollectedAmount" class="block text-[11px] text-slate-500">集金額（円）</label>
                                <input type="number" id="checkinCollectedAmount" name="collected_amount" min="0" max="1000000"
                                    class="w-full bg-white border border-slate-300 rounded-lg py-1 px-2 font-mono text-slate-800">
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 space-y-2">
                        <div class="font-bold text-slate-800">🪪 初回交付物（許可証・商店街指定ゴミ袋45L×2）</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <div id="checkinPermitElsewhereNotice" class="hidden text-[11px] font-bold text-emerald-700"></div>
                                <label id="checkinPermitLabel" class="flex items-center space-x-2 font-bold text-slate-700 cursor-pointer">
                                    <input type="checkbox" id="checkinPermitIssued" name="permit_issued" value="1" class="rounded border-slate-300 text-indigo-600">
                                    <span>出店許可証 交付済</span>
                                </label>
                            </div>
                            <div>
                                <div id="checkinBagsElsewhereNotice" class="hidden text-[11px] font-bold text-emerald-700"></div>
                                <label id="checkinBagsLabel" class="flex items-center space-x-2 font-bold text-slate-700 cursor-pointer">
                                    <input type="checkbox" id="checkinBagsIssued" name="base_garbage_bags_issued" value="1" class="rounded border-slate-300 text-indigo-600">
                                    <span>基本ゴミ袋(45L×2) 交付済</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl border border-orange-200 bg-orange-50/50 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-orange-950">🛍️ 追加ゴミ袋販売（本日）</span>
                            <span class="font-mono font-bold text-orange-800" id="checkinBagSalesPreview">¥0</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="checkinBag45Qty" class="block text-[11px] text-slate-700 font-bold mb-0.5">45L 枚数 (¥{{ number_format($bagPrices['bag_45l_price']) }})</label>
                                <input type="number" id="checkinBag45Qty" name="extra_bag_45l_qty" min="0" max="500" value="0"
                                    class="w-full bg-white border border-slate-300 rounded-lg py-1 px-2 font-mono">
                            </div>
                            <div>
                                <label for="checkinBag70Qty" class="block text-[11px] text-slate-700 font-bold mb-0.5">70L 枚数 (¥{{ number_format($bagPrices['bag_70l_price']) }})</label>
                                <input type="number" id="checkinBag70Qty" name="extra_bag_70l_qty" min="0" max="500" value="0"
                                    class="w-full bg-white border border-slate-300 rounded-lg py-1 px-2 font-mono">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="checkinNotesInput" class="block font-bold text-slate-700 mb-1">受付メモ</label>
                        <textarea id="checkinNotesInput" name="notes" rows="2" maxlength="1000"
                            class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5"></textarea>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-200">
                        <button type="button" class="btn-close-checkin-modal px-3.5 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg font-bold cursor-pointer">キャンセル</button>
                        <button type="submit" id="checkinModalSubmitBtn" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold cursor-pointer">💾 受付情報を保存</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 日別 貸出備品引渡・返却モーダル -->
        <div id="gozaHandoverModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-5 shadow-xl space-y-4 border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                    <div>
                        <h3 class="text-base font-bold text-slate-900" id="handoverModalTitle">本日 貸出備品 引渡・返却記録</h3>
                        <div class="text-[11px] text-slate-500">1日目終了時は全量一旦返却、2日目は朝再貸出→夕方最終返却を記録します</div>
                    </div>
                    <button type="button" class="btn-close-handover-modal text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">✕</button>
                </div>
                <form id="gozaHandoverForm" method="POST" action="" class="space-y-3 text-xs">
                    <div class="flex justify-end space-x-2">
                        <button type="button" id="btnDeliverAllHandover" class="px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg font-bold cursor-pointer">
                            → 契約数を全数「引渡済」にセット
                        </button>
                        <button type="button" id="btnReturnAllHandover" class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg font-bold cursor-pointer">
                            ✓ 引渡数を全数「返却済」にセット
                        </button>
                    </div>
                    <div id="handoverModalList" class="space-y-2 max-h-80 overflow-y-auto"></div>
                    <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-200">
                        <button type="button" class="btn-close-handover-modal px-3.5 py-1.5 bg-white border border-slate-300 text-slate-700 rounded-lg font-bold cursor-pointer">キャンセル</button>
                        <button type="submit" id="handoverModalSubmitBtn" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold cursor-pointer">💾 引渡・返却を保存</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @vite(['resources/js/goza-checkin.js'])
</x-layouts.app>
