<!-- ヘッダー通知ベル (未対応現場要請) -->
<div class="nav-dropdown relative shrink-0">
    <button type="button"
        id="header-notification-bell"
        aria-label="現場要請通知"
        title="未対応の班長現場要請"
        class="dropdown-trigger relative inline-flex items-center justify-center p-1.5 text-slate-300 hover:text-white hover:bg-slate-800 rounded-lg transition cursor-pointer">
        <span class="text-sm leading-none">🔔</span>
        <span id="header-notification-badge"
            data-section-request-count="global"
            data-count-format="badge-cap"
            class="{{ ($headerPendingRequestsCount ?? 0) > 0 ? '' : 'hidden ' }}absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white font-mono text-[10px] font-bold flex items-center justify-center shadow-xs">
            {{ ($headerPendingRequestsCount ?? 0) > 99 ? '99+' : ($headerPendingRequestsCount ?? 0) }}
        </span>
    </button>

    <div class="dropdown-menu hidden absolute right-0 mt-1.5 w-80 sm:w-96 max-h-[calc(100vh-4.5rem)] overflow-y-auto bg-slate-900 border border-slate-700/80 rounded-2xl shadow-xl p-2 z-50">
        <div class="px-2.5 py-1.5 border-b border-slate-800 flex items-center justify-between">
            <span class="text-xs font-bold text-white flex items-center space-x-1.5">
                <span>🔔</span>
                <span>未対応の現場要請 (<span data-section-request-count="global">{{ $headerPendingRequestsCount ?? 0 }}</span>件)</span>
            </span>
            <span class="text-[10px] text-slate-400 font-mono">全運行日</span>
        </div>

        <div data-section-request-list class="{{ ($headerPendingRequests ?? collect())->isNotEmpty() ? '' : 'hidden ' }}divide-y divide-slate-800/80 mt-1">
            @foreach(($headerPendingRequests ?? collect()) as $req)
            <div data-section-request-card="{{ $req->id }}" class="p-2.5 rounded-xl hover:bg-slate-800/70 transition space-y-1.5 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-slate-100 truncate">
                            [{{ $req->section?->name ?? '班' }}] {{ $req->presenter()->typeLabel() }}
                        </div>
                        <div class="text-[11px] text-slate-300 mt-0.5">
                            @if($req->request_type === 'equipment')
                            機材: <strong class="text-white">{{ $req->equipment_name }}</strong> × {{ $req->requested_count }}
                            @else
                            応援要請: <strong class="text-white">+{{ $req->requested_count }}名</strong>
                            @endif
                        </div>
                    </div>
                    <span data-section-request-status-badge
                        data-approved-classes="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-500/20 text-sky-300 border border-sky-400/30"
                        class="shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $req->status === 'pending' ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-sky-500/20 text-sky-300 border border-sky-400/30' }}">
                        {{ $req->presenter()->statusLabel() }}
                    </span>
                </div>

                @if($req->reason)
                <p class="text-[11px] text-slate-400 line-clamp-2">{{ $req->reason }}</p>
                @endif

                <div class="flex items-center justify-between gap-2 pt-1">
                    <div class="text-[10px] text-slate-400 truncate">
                        申請: {{ $req->requestedByStaff?->name ?? '班長' }}
                        @if($req->target_date)
                        · <span class="font-mono">{{ $req->target_date->format('m/d') }}</span>
                        @endif
                        · <a href="{{ route('assignments.index', array_filter(['festival_edition_id' => $req->festival_edition_id, 'date' => $req->target_date?->toDateString(), 'tab' => 'dispatch'])) }}" class="text-indigo-300 hover:underline">配置・応援を開く</a>
                    </div>

                    @can('update', $req)
                    <div class="flex items-center space-x-1 shrink-0">
                        @if($req->status === 'pending')
                        <button type="button"
                            data-section-request-action="approved"
                            data-update-url="{{ route('section-requests.update-status', $req) }}"
                            class="px-2 py-0.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded text-[10px] font-bold transition cursor-pointer">
                            手配
                        </button>
                        @endif
                        <button type="button"
                            data-section-request-action="resolved"
                            data-update-url="{{ route('section-requests.update-status', $req) }}"
                            class="px-2 py-0.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded text-[10px] font-bold transition cursor-pointer">
                            完了
                        </button>
                    </div>
                    @endcan
                </div>
            </div>
            @endforeach
        </div>
        <div data-section-request-empty class="{{ ($headerPendingRequests ?? collect())->isNotEmpty() ? 'hidden ' : '' }}py-6 px-3 text-center text-xs text-slate-400">
            現在、未対応の現場要請はありません。
        </div>
    </div>
</div>