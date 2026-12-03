<!-- 予定・スケジュール 登録・編集共通モーダル (Schedules & Calendar 共通) -->
<div id="modal-schedule-form"
    data-schedules-store-url="{{ route('schedules.store') }}"
    data-default-date="{{ $defaultDate ?? now()->format('Y-m-d') }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="scheduleFormModalTitle"
    class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-action="close-schedule-form-modal"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all border border-slate-200 z-10">
            <form id="scheduleMutationForm" method="POST" action="{{ route('schedules.store') }}" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="_method" id="scheduleFormMethod" value="POST">

                <!-- モーダルヘッダー -->
                <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center space-x-2 min-w-0">
                        <span id="modalCategoryIcon" class="text-xl shrink-0">🤝</span>
                        <h2 class="text-sm font-bold text-slate-800 min-w-0 truncate" id="scheduleFormModalTitle">新しい予定・会議の登録</h2>
                    </div>
                    <button type="button" data-action="close-schedule-form-modal" class="text-slate-400 hover:text-slate-600 transition text-sm p-1 shrink-0 cursor-pointer">
                        ✕
                    </button>
                </div>

                <!-- スクロール領域 -->
                <div class="p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                    <!-- タイムテーブル連動時の注意バナー -->
                    <div id="scheduleLinkedWarning" class="hidden p-3.5 bg-amber-50 border border-amber-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start space-x-2.5">
                            <span class="text-lg p-1.5 bg-white rounded-lg shadow-2xs border border-amber-200 shrink-0">🏮</span>
                            <div>
                                <h3 class="text-xs font-bold text-amber-900">この予定は運行スケジュール（タイムテーブル）と自動連動しています</h3>
                                <p class="text-[11px] text-amber-700 mt-0.5 leading-relaxed">
                                    運行日・開催時間枠・名称などは「タイムテーブル編集画面」で変更すると、本スケジュールへ自動的に反映されます。
                                </p>
                            </div>
                        </div>
                        <a id="scheduleLinkedTimetableLink" href="#"
                            class="hidden px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-[11px] font-bold transition shadow-xs items-center space-x-1 shrink-0 whitespace-nowrap">
                            <span>⏱️</span>
                            <span>運行タイムテーブル</span>
                        </a>
                    </div>

                    <!-- 種別（カテゴリ）選択 -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5 whitespace-nowrap">予定の種別（カテゴリ） <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach($categoryOptions as $palette)
                            <label class="cursor-pointer">
                                <input type="radio" name="category" value="{{ $palette['key'] }}" data-icon="{{ $palette['icon'] }}" class="peer sr-only">
                                <div class="peer-checked:ring-2 peer-checked:ring-indigo-600 peer-checked:bg-indigo-50 peer-checked:border-indigo-300 border border-slate-200 rounded-xl px-2.5 py-2 flex items-center justify-center gap-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition whitespace-nowrap">
                                    <span class="text-sm leading-none shrink-0">{{ $palette['icon'] }}</span>
                                    <span>{{ $palette['name'] }}</span>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- スケジュール名 -->
                    <div>
                        <label for="eventTitle" class="block text-xs font-bold text-slate-700 mb-1 whitespace-nowrap">タイトル <span class="text-red-500">*</span></label>
                        <input type="text" id="eventTitle" name="title" required
                            placeholder="例: 第1回 警備・動線事前協議"
                            class="w-full px-3.5 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <!-- 日程指定モード切り替え（単日時刻指定 vs 期間指定） -->
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-700 whitespace-nowrap">📅 日付・期間の設定</span>
                            <div class="inline-flex bg-slate-200/80 p-0.5 rounded-lg text-xs font-bold shrink-0" id="modeSwitchContainer">
                                <button type="button" id="btnModeSingle" data-date-mode="single"
                                    class="px-2.5 py-1 rounded-md text-[11px] bg-white text-indigo-700 shadow-xs cursor-pointer whitespace-nowrap">
                                    単日
                                </button>
                                <button type="button" id="btnModePeriod" data-date-mode="period"
                                    class="px-2.5 py-1 rounded-md text-[11px] text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap">
                                    期間指定
                                </button>
                            </div>
                        </div>

                        <!-- 単日指定時 -->
                        <div id="singleDateFields" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-1">
                                <label for="eventDate" class="block text-[11px] font-bold text-slate-600 mb-1 whitespace-nowrap">開催日 <span class="text-red-500">*</span></label>
                                <input type="date" id="eventDate" name="start_date" required
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                            </div>
                            <div id="timeFields" class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="eventStartTime" class="block text-[11px] font-bold text-slate-600 mb-1 whitespace-nowrap">開始時刻 <span class="text-slate-400 font-normal">（任意）</span></label>
                                    <input type="time" id="eventStartTime" name="start_time"
                                        class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                                </div>
                                <div>
                                    <label for="eventEndTime" class="block text-[11px] font-bold text-slate-600 mb-1 whitespace-nowrap">終了時刻 <span class="text-slate-400 font-normal">（任意）</span></label>
                                    <input type="time" id="eventEndTime" name="end_time"
                                        class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                                </div>
                            </div>
                        </div>

                        <!-- 期間指定時 -->
                        <div id="periodDateFields" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="eventStartDate" class="block text-[11px] font-bold text-slate-600 mb-1 whitespace-nowrap">開始日 <span class="text-red-500">*</span></label>
                                <input type="date" id="eventStartDate" name="start_date" disabled
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                            </div>
                            <div>
                                <label for="eventEndDate" class="block text-[11px] font-bold text-slate-600 mb-1 whitespace-nowrap">終了日（締切日） <span class="text-red-500">*</span></label>
                                <input type="date" id="eventEndDate" name="end_date" disabled
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                            </div>
                        </div>
                    </div>

                    <!-- 開催場所 & 担当スタッフ -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="eventLocation" class="block text-xs font-bold text-slate-700 mb-1 whitespace-nowrap">場所・会場 <span class="text-slate-400 font-normal">（任意）</span></label>
                            <input type="text" id="eventLocation" name="location" placeholder="例: コミュニティルーム / オンライン"
                                class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="eventStaffId" class="block text-xs font-bold text-slate-700 mb-1 whitespace-nowrap" id="hostFieldLabel">担当スタッフ <span class="text-slate-400 font-normal">（任意・未定可）</span></label>
                            <select id="eventStaffId" name="staff_id" class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">未設定（後から指定）</option>
                                @foreach($staffs as $staff)
                                <option value="{{ $staff->id }}">
                                    {{ $staff->name }} @if($staff->affiliation)({{ $staff->affiliation }})@endif
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- ステータス & 共有告知 -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                        <div id="statusFieldContainer">
                            <label for="eventStatus" class="block text-xs font-bold text-slate-700 mb-1 whitespace-nowrap">ステータス <span class="text-red-500">*</span></label>
                            <select id="eventStatus" name="status" required class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" {{ $key === 'planned' ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <span class="block text-xs font-bold text-slate-700 mb-1 whitespace-nowrap">共有告知（LINE告知テキスト）</span>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="cursor-pointer">
                                    <input type="radio" id="eventHasAnnouncementOff" name="has_announcement" value="0" checked class="peer sr-only">
                                    <div class="peer-checked:ring-2 peer-checked:ring-slate-500 peer-checked:bg-slate-100 border border-slate-200 rounded-lg px-2.5 py-1.5 text-center text-xs font-bold text-slate-600 hover:bg-slate-50 transition whitespace-nowrap">
                                        告知なし
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" id="eventHasAnnouncementOn" name="has_announcement" value="1" class="peer sr-only">
                                    <div class="peer-checked:ring-2 peer-checked:ring-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 border border-slate-200 rounded-lg px-2.5 py-1.5 text-center text-xs font-bold text-slate-700 hover:bg-slate-50 transition whitespace-nowrap">
                                        💬 告知あり
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- 詳細説明・議題 -->
                    <div>
                        <label for="eventDescription" class="block text-xs font-bold text-slate-700 mb-1 whitespace-nowrap">内容・議題・詳細メモ <span class="text-slate-400 font-normal">（任意）</span></label>
                        <textarea id="eventDescription" name="description" rows="3"
                            placeholder="議題や資機材、連絡事項など"
                            class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                </div>

                <!-- モーダルフッター操作 -->
                <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2 shrink-0">
                    <button type="button" data-action="close-schedule-form-modal"
                        class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs whitespace-nowrap">
                        キャンセル
                    </button>
                    <button type="submit" id="submitScheduleFormBtn"
                        class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-2xs transition cursor-pointer whitespace-nowrap">
                        登録する
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
