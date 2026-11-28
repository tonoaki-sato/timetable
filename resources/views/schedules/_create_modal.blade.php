<!-- 新規予定登録モーダル (Calendar & Schedules 共通) -->
<div id="newEventModal"
    data-schedules-store-url="{{ route('schedules.store') }}"
    data-default-date="{{ $defaultDate ?? now()->format('Y-m-d') }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modalTitle"
    class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-action="close-new-event-modal"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-xl bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden z-10 transition transform">
            <!-- モーダルヘッダー -->
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <span id="modalCategoryIcon" class="text-xl">🤝</span>
                    <h2 class="text-base font-bold" id="modalTitle">新しい予定・会議の登録</h2>
                </div>
                <button type="button" data-action="close-new-event-modal" class="text-slate-400 hover:text-white transition text-lg cursor-pointer">✕</button>
            </div>

            <!-- フォーム本体 -->
            <form id="newEventForm" method="POST" action="{{ route('schedules.store') }}" class="p-6 space-y-4">
                @csrf

                <!-- 種別（カテゴリ）選択 -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">予定の種別（カテゴリ） <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        @foreach($categoryOptions as $palette)
                        <label class="cursor-pointer">
                            <input type="radio" name="category" value="{{ $palette['key'] }}" class="peer sr-only">
                            <div class="peer-checked:ring-2 peer-checked:ring-indigo-600 peer-checked:bg-indigo-50 border border-slate-200 rounded-xl p-2 text-center text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                                <span class="block text-base mb-0.5">{{ $palette['icon'] }}</span>
                                <span class="text-[11px]">{{ $palette['name'] }}</span>
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>

                <!-- スケジュール名 -->
                <div>
                    <label for="eventTitle" class="block text-xs font-bold text-slate-700 mb-1">タイトル <span class="text-red-500">*</span></label>
                    <input type="text" id="eventTitle" name="title" required
                        placeholder="例: 第1回 警備・動線事前協議"
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- 日程指定モード切り替え（単日時刻指定 vs 期間指定） -->
                <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700">📅 日付・期間の設定</span>
                        <div class="inline-flex bg-slate-200/80 p-0.5 rounded-lg text-xs font-bold" id="modeSwitchContainer">
                            <button type="button" id="btnModeSingle" data-date-mode="single"
                                class="px-2.5 py-1 rounded-md text-[11px] bg-white text-indigo-700 shadow-xs cursor-pointer">
                                単日
                            </button>
                            <button type="button" id="btnModePeriod" data-date-mode="period"
                                class="px-2.5 py-1 rounded-md text-[11px] text-slate-600 hover:text-slate-900 cursor-pointer">
                                期間指定
                            </button>
                        </div>
                    </div>

                    <!-- 単日指定時 -->
                    <div id="singleDateFields" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="sm:col-span-1">
                            <label for="eventDate" class="block text-[11px] font-bold text-slate-600 mb-1">開催日 <span class="text-red-500">*</span></label>
                            <input type="date" id="eventDate" name="start_date" required
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                        </div>
                        <div id="timeFields" class="sm:col-span-2 grid grid-cols-2 gap-2">
                            <div>
                                <label for="eventStartTime" class="block text-[11px] font-bold text-slate-600 mb-1">開始時刻 <span class="text-red-500">*</span></label>
                                <input type="time" id="eventStartTime" name="start_time" value="18:00"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                            </div>
                            <div>
                                <label for="eventEndTime" class="block text-[11px] font-bold text-slate-600 mb-1">終了時刻</label>
                                <input type="time" id="eventEndTime" name="end_time" value="20:00"
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                            </div>
                        </div>
                    </div>

                    <!-- 期間指定時（年間スケジュールのみ） -->
                    <div id="periodDateFields" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label for="eventStartDate" class="block text-[11px] font-bold text-slate-600 mb-1">開始日 <span class="text-red-500">*</span></label>
                            <input type="date" id="eventStartDate" name="start_date_period"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                        </div>
                        <div>
                            <label for="eventEndDate" class="block text-[11px] font-bold text-slate-600 mb-1">終了日（締切日） <span class="text-red-500">*</span></label>
                            <input type="date" id="eventEndDate" name="end_date"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono">
                        </div>
                    </div>
                </div>

                <!-- 開催場所 & 主催・担当者 -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="eventLocation" class="block text-xs font-bold text-slate-700 mb-1">場所・会場 <span class="text-slate-400 font-normal">（任意）</span></label>
                        <input type="text" id="eventLocation" name="location" placeholder="例: コミュニティルーム / オンライン"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label for="eventStaffId" class="block text-xs font-bold text-slate-700 mb-1" id="hostFieldLabel">主催・担当スタッフ <span class="text-slate-400 font-normal">（任意・未定可）</span></label>
                        <select id="eventStaffId" name="staff_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">未設定（後から指定）</option>
                            @foreach($staffs as $staff)
                            <option value="{{ $staff->id }}">
                                {{ $staff->name }} @if($staff->affiliation)({{ $staff->affiliation }})@endif
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- ステータス（年間スケジュール用） -->
                <div id="statusFieldContainer">
                    <label for="eventStatus" class="block text-xs font-bold text-slate-700 mb-1">ステータス</label>
                    <select id="eventStatus" name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" {{ $key === 'planned' ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- 詳細説明・議題 -->
                <div>
                    <label for="eventDescription" class="block text-xs font-bold text-slate-700 mb-1">内容・議題・詳細メモ <span class="text-slate-400 font-normal">（任意）</span></label>
                    <textarea id="eventDescription" name="description" rows="2"
                        placeholder="議題や資機材、連絡事項など"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>

                <!-- モーダルフッター操作 -->
                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" data-action="close-new-event-modal"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition cursor-pointer">
                        キャンセル
                    </button>
                    <button type="submit" id="submitEventBtn"
                        class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition cursor-pointer">
                        登録する
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
