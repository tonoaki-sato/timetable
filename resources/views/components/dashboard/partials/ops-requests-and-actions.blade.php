<!-- 中央カラム (4): 未対応の現場要請 ＋ ござ市当日・インシデント速報 -->
<div class="lg:col-span-4 space-y-3">
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <h3 class="text-xs font-bold text-slate-900 flex items-center space-x-1.5">
                <span>📣</span>
                <span>班長現場要請（即時手配）</span>
            </h3>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold {{ $operations->pendingSectionRequestsCount > 0 ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-slate-100 text-slate-600' }}">
                <span data-section-request-count="timetable">{{ $operations->pendingSectionRequestsCount }}</span>件
            </span>
        </div>

        <div data-section-request-list class="{{ $operations->pendingSectionRequests->isNotEmpty() ? '' : 'hidden ' }}space-y-2 max-h-64 overflow-y-auto pr-0.5">
            @foreach($operations->pendingSectionRequests as $req)
                <div data-section-request-card="{{ $req->id }}" class="p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1.5 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate">
                                [{{ $req->section?->name ?? '班' }}] {{ $req->presenter()->typeLabel() }}
                            </div>
                            <div class="text-[11px] text-slate-700">
                                @if($req->request_type === 'equipment')
                                    機材: <strong>{{ $req->equipment_name }}</strong> × {{ $req->requested_count }}
                                @else
                                    応援要請: <strong>+{{ $req->requested_count }}名</strong>
                                @endif
                            </div>
                        </div>
                        <span data-section-request-status-badge
                            data-approved-classes="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold border bg-sky-50 text-sky-800 border-sky-200"
                            class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $req->status === 'pending' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-sky-50 text-sky-800 border-sky-200' }}">
                            {{ $req->presenter()->statusLabel() }}
                        </span>
                    </div>
                    @if($req->reason)
                        <p class="text-[11px] text-slate-600 line-clamp-2">{{ $req->reason }}</p>
                    @endif
                    @can('update', $req)
                        <div class="flex items-center justify-end space-x-1.5 pt-1 border-t border-slate-200/70">
                            @if($req->status === 'pending')
                                <button type="button"
                                    data-section-request-action="approved"
                                    data-update-url="{{ route('section-requests.update-status', $req) }}"
                                    class="px-2 py-0.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded text-[10px] font-bold cursor-pointer">
                                    手配中にする
                                </button>
                            @endif
                            <button type="button"
                                data-section-request-action="resolved"
                                data-update-url="{{ route('section-requests.update-status', $req) }}"
                                class="px-2 py-0.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[10px] font-bold cursor-pointer">
                                対応完了
                            </button>
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
        <div data-section-request-empty class="{{ $operations->pendingSectionRequests->isNotEmpty() ? 'hidden ' : '' }}py-5 text-center text-xs text-slate-400">
            現在、未対応の班長現場要請はありません。
        </div>
    </div>

    <!-- ござ市 当日速報＆インシデント -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <h3 class="text-xs font-bold text-slate-900 flex items-center space-x-1.5">
                <span>🚨</span>
                <span>ござ市 集金・インシデント速報</span>
            </h3>
            <div class="flex items-center gap-2 text-[11px] font-bold">
                <a href="{{ route('goza.checkin.index', array_filter(['festival_edition_id' => $tt->festival_edition_id])) }}" class="text-emerald-700 hover:underline">
                    🧾 帳票・転記へ →
                </a>
                <a href="{{ route('goza.incidents.index', array_filter(['festival_edition_id' => $tt->festival_edition_id])) }}" class="text-indigo-600 hover:underline">
                    事案記録 →
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2 text-xs">
            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                <div class="text-[10px] text-slate-500 font-bold">💴 本日集金合計</div>
                <div class="text-sm font-mono font-bold text-indigo-700 mt-0.5">
                    ¥{{ number_format((int) ($goza['collected_today_amount'] ?? 0)) }}
                </div>
            </div>
            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                <div class="text-[10px] text-slate-500 font-bold">🛍️ 当日追加販売</div>
                <div class="text-sm font-mono font-bold text-orange-700 mt-0.5">
                    ¥{{ number_format((int) ($goza['item_sales_today_amount'] ?? 0)) }}
                </div>
            </div>
        </div>

        <div class="space-y-1.5 max-h-48 overflow-y-auto">
            @forelse($operations->recentGozaIncidents as $inc)
                <div class="p-2 rounded-lg border border-red-200/80 bg-red-50/40 text-xs space-y-0.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-bold text-red-900 truncate">{{ $inc->application?->vendor?->name ?? '出店者' }}</span>
                        <span class="text-[10px] font-mono text-slate-500 shrink-0">{{ $inc->occurred_at?->format('H:i') }}</span>
                    </div>
                    <p class="text-[11px] text-slate-700 line-clamp-2">{{ $inc->description }}</p>
                </div>
            @empty
                <div class="py-3 text-center text-[11px] text-slate-400">本日のインシデント記録はありません</div>
            @endforelse
        </div>
    </div>
</div>

<!-- 右カラム (3): 当日クイックコマンド ＋ ハートビート同期 -->
<div class="lg:col-span-3 space-y-3">
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3 space-y-2">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <h3 class="text-xs font-bold text-slate-900 flex items-center space-x-1">
                <span>🚀</span>
                <span>当日クイック操作</span>
            </h3>
            <button type="button" id="dashboard-manual-refresh"
                class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded text-[10px] font-bold flex items-center space-x-1 cursor-pointer">
                <span id="dashboard-refresh-icon">🔄</span>
                <span>同期</span>
            </button>
        </div>
        <div class="text-[10px] font-mono text-slate-500 flex items-center justify-between px-1">
            <span>同期状態:</span>
            <span id="dashboard-realtime-status" class="font-bold text-emerald-700">オンライン</span>
        </div>

        <div class="space-y-1.5 text-xs pt-1">
            <a href="{{ route('timetable.index', ['timetable_id' => $tt->id]) }}"
                class="flex items-center justify-between p-2 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 font-bold text-indigo-900 transition">
                <span>⏱️ 当日進行表マトリクス</span>
                <span>→</span>
            </a>
            <a href="{{ route('assignments.index', array_filter(['festival_edition_id' => $tt->festival_edition_id, 'date' => $tt->target_date?->toDateString(), 'tab' => 'dispatch'])) }}"
                class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-indigo-50 border border-slate-200 font-bold text-slate-800 transition">
                <span>🚐 班別配置・本部応援</span>
                <span>→</span>
            </a>
            <a href="{{ route('goza.checkin.index', array_filter(['festival_edition_id' => $tt->festival_edition_id])) }}"
                class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-emerald-50 border border-slate-200 font-bold text-slate-800 transition">
                <span>🧾 当日受付・集金（帳票・転記）</span>
                <span>→</span>
            </a>
            <a href="{{ route('site-maps.index', ['festival_edition_id' => $tt->festival_edition_id, 'map_type' => 'logistics_route']) }}"
                class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-amber-50 border border-slate-200 font-bold text-slate-800 transition">
                <span>🚚 搬入・搬出経路図（白地図）</span>
                <span>→</span>
            </a>
            <a href="{{ route('timetables.show', $tt) }}"
                class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 font-bold text-slate-700 transition">
                <span>🖨️ 運行別帳票PDF出力</span>
                <span>→</span>
            </a>
        </div>
    </div>
</div>
