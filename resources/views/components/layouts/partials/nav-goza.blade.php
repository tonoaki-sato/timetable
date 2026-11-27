<!-- 🎪 ござ市 ▾ -->
<div class="relative nav-dropdown shrink-0">
    <button type="button"
        class="dropdown-trigger px-2 py-1 lg:px-2.5 lg:py-1.5 rounded-lg text-xs font-bold transition flex items-center space-x-1 whitespace-nowrap cursor-pointer shrink-0 {{ $nav->isGozaActive() ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
        <span>🎪</span>
        <span>ござ市</span>
        <span class="text-[9px] opacity-75">▼</span>
    </button>
    <div class="dropdown-menu hidden absolute left-0 mt-1.5 w-[540px] lg:w-[580px] max-h-[calc(100vh-4.5rem)] overflow-y-auto bg-slate-900 border border-slate-700/80 rounded-2xl shadow-2xl p-2 z-50">
        <div class="grid grid-cols-2 gap-2">
            <!-- 左カラム: 募集・審査・料金 -->
            <div class="space-y-1">
                <div class="px-2.5 py-1 text-[10px] font-bold text-slate-300 uppercase tracking-wider bg-slate-800/80 rounded-lg flex items-center justify-between">
                    <span>📋 回次・料金・基準設定</span>
                    <span class="text-[9px] text-orange-300 font-mono font-bold">基盤</span>
                </div>
                <div class="space-y-0.5">
                    <a href="{{ route('festival-editions.index') }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('festival-editions.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">📅</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">開催回次管理</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">年度別の開催回次と1・2日目日程の統括</p>
                        </div>
                    </a>
                    @can('viewAny', App\Models\GozaFeeMaster::class)
                        <a href="{{ route('goza.pricing.index') }}"
                            class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('goza.pricing.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                            <span class="text-base shrink-0">💴</span>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold whitespace-nowrap truncate">料金・貸出単価設定</div>
                                <p class="text-[10px] text-slate-400 truncate mt-0.5">随時改定の出店料・貸出品・ゴミ袋単価</p>
                            </div>
                        </a>
                    @endcan
                    <a href="{{ route('goza.applications.index') }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('goza.applications.index') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">📝</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">申込一覧・審査・抽選</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">手動登録・審査ランク・結果通知管理</p>
                        </div>
                    </a>
                    @can('import', App\Models\GozaApplication::class)
                        <a href="{{ route('goza.applications.import') }}"
                            class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('goza.applications.import*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                            <span class="text-base shrink-0">📤</span>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold whitespace-nowrap truncate">Web申込CSVインポート</div>
                                <p class="text-[10px] text-slate-400 truncate mt-0.5">28項目CSVの解析＆クレンジング</p>
                            </div>
                        </a>
                    @endcan
                </div>
            </div>

            <!-- 右カラム: 関連マスター・運用 -->
            <div class="space-y-1">
                <div class="px-2.5 py-1 text-[10px] font-bold text-slate-300 uppercase tracking-wider bg-slate-800/80 rounded-lg flex items-center justify-between">
                    <span>🏪 出店者・資機材連携</span>
                    <span class="text-[9px] text-emerald-300 font-mono font-bold">連携</span>
                </div>
                <div class="space-y-0.5">
                    <a href="{{ route('vendors.index') }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('vendors.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🏪</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">出店者台帳・評価・相性NG</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">加盟区分・過去評価(○●★)・相性NG管理</p>
                        </div>
                    </a>
                    @if($nav->hasTimetables() && ($targetGozaTimetable = $nav->targetPrintTimetable()))
                    <a href="{{ route('timetables.goza.extinguishers.index', $targetGozaTimetable) }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('timetables.goza.extinguishers.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🧯</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">区画配置＆消火器算定</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">消火器4ルール算定・相性NG・衛生例外</p>
                        </div>
                    </a>
                    <a href="{{ route('timetables.goza.checkin.index', $targetGozaTimetable) }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('timetables.goza.checkin.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">📋</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">当日受付・集金・貸出返却</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">9時受付・2日分横断判定・毎夕返却再貸出</p>
                        </div>
                    </a>
                    <a href="{{ route('timetables.goza.setup-patrol.index', $targetGozaTimetable) }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('timetables.goza.setup-patrol.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🦺</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">設営巡回＆消火器持参配布</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">10時設営安全確認・消火器持参＆17時回収</p>
                        </div>
                    </a>
                    <a href="{{ route('timetables.goza.incidents.index', $targetGozaTimetable) }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('timetables.goza.incidents.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🚨</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">現場インシデント記録</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">越境・ゴミ違反・破損等の即時記録</p>
                        </div>
                    </a>
                    @endif
                    <a href="{{ route('goza.settlement.index') }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('goza.settlement.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">📊</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">事後精算＆年度評価確定</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">実収支集計・次回審査向け評価(○●★)</p>
                        </div>
                    </a>
                    <a href="{{ route('goza.equipments.summary') }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('goza.equipments.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">🧮</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">貸出備品集計・発注・搬出</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">不足購入判定・レンタル発注・搬出入連携</p>
                        </div>
                    </a>
                    <a href="{{ route('equipments.index') }}"
                        class="flex items-center space-x-2 p-2 rounded-xl transition {{ request()->routeIs('equipments.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-200 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base shrink-0">📦</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold whitespace-nowrap truncate">資機材在庫・規格管理</div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">委員会保有在庫と三方幕規格の分離管理</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
