<x-layouts.app title="開催回次管理">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

    <!-- 1. ナビゲーション & ヘッダー -->
    <x-page-header
        title="開催回次管理"
        icon="🎪"
        description="保土ケ谷宿場まつり・ござ市の年度別開催回次（第34回等）と運行日程の紐づけを管理します。">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">🎪 ござ市</span>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">📅 開催回次管理</span>
        </x-slot:breadcrumbs>

        <x-slot:actions>
            @can('create', App\Models\FestivalEdition::class)
                <x-ui.button variant="header-action" id="btn-open-create-edition" data-store-url="{{ route('festival-editions.store') }}">
                    <span>➕</span>
                    <span>新規開催回を登録</span>
                </x-ui.button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @php
        $systemMasterTabs = [
            ['key' => 'festival-editions', 'label' => '開催回次', 'icon' => '🗓️', 'url' => route('festival-editions.index')],
            ['key' => 'timetables', 'label' => '運行日程', 'icon' => '📆', 'url' => route('timetables.index')],
        ];
        if (auth()->user()?->can('viewAny', App\Models\User::class)) {
            $systemMasterTabs[] = ['key' => 'users', 'label' => 'ユーザー管理', 'icon' => '🔐', 'url' => route('users.index')];
        }
    @endphp
    <x-section-tabs label="開催・システム管理セクション" active="festival-editions" :tabs="$systemMasterTabs" />

    <x-ui.validation-errors title="開催回次の入力内容にエラーがあります。" />

    <!-- 2. 開催回次一覧テーブル -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">開催年 / 回次</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">開催回名称</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">ステータス</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">紐づく運行日程</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-right">申込件数</th>
                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-right">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($editions as $edition)
                        @php
                            $payloadJson = json_encode($edition->presenter()->toModalPayload(), JSON_UNESCAPED_UNICODE);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3 whitespace-nowrap font-mono font-bold text-slate-800">
                                {{ $edition->year }}年
                                @if($edition->edition_number)
                                    <span class="ml-1 text-[11px] text-slate-500 font-sans">第{{ $edition->edition_number }}回</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <button type="button"
                                    class="btn-view-edition font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left"
                                    data-edition="{{ $payloadJson }}">
                                    {{ $edition->name }}
                                </button>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $edition->presenter()->statusBadgeClasses() }}">
                                    {{ $edition->presenter()->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700 font-mono">
                                {{ $edition->presenter()->timetableRangeText() }}
                                <span class="text-[11px] text-slate-400 font-sans ml-1">({{ $edition->timetables_count ?? $edition->timetables->count() }}日)</span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-right font-mono font-bold text-slate-800">
                                {{ number_format((int) ($edition->goza_applications_count ?? 0)) }} 件
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center space-x-1.5">
                                    @can('update', $edition)
                                        <button type="button"
                                            class="btn-edit-edition inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                            data-edition="{{ $payloadJson }}">
                                            <span>✏️</span>
                                            <span>編集</span>
                                        </button>
                                    @endcan
                                    @can('delete', $edition)
                                        <form method="POST" action="{{ route('festival-editions.destroy', $edition) }}" class="inline"
                                            data-confirm="開催回次「{{ $edition->name }}」を削除しますか？&#10;※ 申込や評価実績がある場合は十分ご注意ください。">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button variant="delete" size="xs" type="submit">
                                                <span>🗑️</span>
                                                <span>削除</span>
                                            </x-ui.button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state icon="🎪" title="開催回次がまだ登録されていません。" description="右上の「新規開催回を登録」ボタンから登録してください。" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- 1. 閲覧専用詳細モーダル -->
<div id="modal-edition-detail" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="edition-detail-modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden my-auto">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                <h3 id="edition-detail-modal-title" class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                    <span>🎪</span>
                    <span>開催回次 詳細</span>
                </h3>
                <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                    <span class="sr-only">閉じる</span>
                    <span class="text-lg leading-none">✕</span>
                </button>
            </div>
            <div class="p-4 sm:p-6 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                <div class="grid grid-cols-2 gap-3 bg-slate-50 border border-slate-200/80 rounded-xl p-3.5">
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[11px]">開催回名称</span>
                        <span id="detail-edition-name" class="font-bold text-slate-900 text-sm block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">開催年 / 回次</span>
                        <span id="detail-edition-year" class="font-mono font-bold text-slate-800 block mt-0.5">—</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">ステータス</span>
                        <span id="detail-edition-status" class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border bg-slate-100 text-slate-700 border-slate-200 mt-0.5">—</span>
                    </div>
                </div>
                <div>
                    <span class="text-slate-500 block text-[11px] mb-1 font-bold">紐づく運行日程</span>
                    <ul id="detail-edition-timetables" class="space-y-1.5 text-slate-700 bg-slate-50 border border-slate-200/80 rounded-xl p-3"></ul>
                </div>
                <div>
                    <span class="text-slate-500 block text-[11px] mb-1 font-bold">開催回メモ</span>
                    <div id="detail-edition-notes" class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-slate-700 whitespace-pre-wrap">—</div>
                </div>
            </div>
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end shrink-0">
                <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">閉じる</x-ui.button>
            </div>
        </div>
    </div>
</div>

@can('create', App\Models\FestivalEdition::class)
@php
    $hasEditionFormErrors = $errors->any();
@endphp
<!-- 2. 登録・編集モーダル -->
<div id="modal-edition-form"
    class="hidden fixed inset-0 z-50 overflow-y-auto"
    aria-labelledby="edition-form-modal-title"
    role="dialog"
    aria-modal="true"
    data-reopen-on-error="{{ $hasEditionFormErrors ? '1' : '0' }}"
    data-old-action="{{ old('_form_action', route('festival-editions.store')) }}"
    data-old-method="{{ old('_form_method', 'POST') }}">
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
    <div class="flex min-h-full items-center justify-center p-3 sm:p-4">
        <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] w-full sm:max-w-lg rounded-2xl bg-white text-left shadow-xl border border-slate-200 overflow-hidden my-auto">
            <form id="form-edition-mutation" method="POST" action="{{ old('_form_action', route('festival-editions.store')) }}" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" id="edition-form-method" name="_method" value="{{ old('_form_method', 'POST') }}">
                <input type="hidden" id="edition-form-action-mirror" name="_form_action" value="{{ old('_form_action', route('festival-editions.store')) }}">
                <input type="hidden" id="edition-form-method-mirror" name="_form_method" value="{{ old('_form_method', 'POST') }}">

                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                    <h3 id="edition-form-modal-title" class="text-sm font-bold text-slate-800 flex items-center space-x-2">
                        <span>🎪</span>
                        <span>新規開催回の登録</span>
                    </h3>
                    <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                        <span class="sr-only">閉じる</span>
                        <span class="text-lg leading-none">✕</span>
                    </button>
                </div>

                <div class="p-4 sm:p-6 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label for="edition_year" class="block font-bold text-slate-700 mb-1">開催年 <span class="text-red-500">*</span></label>
                            <input type="number" id="edition_year" name="year" value="{{ old('year', now()->year) }}" required min="2000" max="2100"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="edition_number" class="block font-bold text-slate-700 mb-1">開催回次</label>
                            <input type="number" id="edition_number" name="edition_number" value="{{ old('edition_number') }}" min="1" max="999"
                                placeholder="例: 35"
                                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div>
                        <label for="edition_name" class="block font-bold text-slate-700 mb-1">開催回名称 <span class="text-red-500">*</span></label>
                        <input type="text" id="edition_name" name="name" value="{{ old('name') }}" required maxlength="255"
                            placeholder="例: 第35回 保土ケ谷宿場まつり（2027）"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="edition_status" class="block font-bold text-slate-700 mb-1">ステータス <span class="text-red-500">*</span></label>
                        <select id="edition_status" name="status" required
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach(\App\Enums\Goza\FestivalEditionStatus::cases() as $statusCase)
                                <option value="{{ $statusCase->value }}" {{ old('status', 'planning') === $statusCase->value ? 'selected' : '' }}>
                                    {{ $statusCase->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="edition_notes" class="block font-bold text-slate-700 mb-1">開催回メモ</label>
                        <textarea id="edition_notes" name="notes" rows="3" maxlength="2000"
                            placeholder="例: 開催日程・受付時間・特記事項など"
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2 shrink-0">
                    <x-ui.button variant="secondary" size="sm" type="button" class="btn-close-modal">キャンセル</x-ui.button>
                    <x-ui.button variant="primary" size="sm" type="submit" id="edition-form-submit-btn">開催回次を登録する</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@vite(['resources/js/festival-editions.js'])
</x-layouts.app>
