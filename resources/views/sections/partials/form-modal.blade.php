<!-- 2. 新規登録 / 編集モーダル -->
<x-ui.modal id="modal-section-form" title="新規担当班マスター登録" icon="🏷️" max-width="xl">
    <div id="section-form-usage-warning" class="hidden mb-4 p-3 bg-amber-50 border border-amber-200 text-amber-800 text-xs rounded-xl space-y-1">
        <div class="font-bold flex items-center space-x-1.5">
            <span>⚠️</span>
            <span>この担当班は <span id="section-form-usage-count" class="font-mono">0</span> 件の開催回次体制で使用されています</span>
        </div>
        <p class="text-[11px] text-amber-700 leading-relaxed">
            班名・親子関係・テーマカラー・アイコン・標準役割を変更すると、すべての開催回次の進行表・印刷帳票に即座に反映されます。
        </p>
    </div>

    <div id="section-form-errors" class="hidden mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl space-y-1"></div>

    <form id="section-master-form" action="{{ route('sections.store') }}" method="POST" class="space-y-4 text-xs">
        @csrf
        <input type="hidden" id="section-form-method" name="_method" value="POST">

        <!-- 班名 & リアルタイムプレビュー -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
            <div>
                <label for="section-form-name" class="block font-bold text-slate-700 mb-1">
                    担当班名・役割名 <span class="text-red-600">*</span>
                </label>
                <input type="text" id="section-form-name" name="name" required maxlength="100"
                    placeholder="例: 本部、ちょうちん、交通規制・警備"
                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500">表示プレビュー</span>
                <span id="section-preview-badge"
                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold border transition-all duration-150 {{ $colorPaletteMap['slate']['badge'] }}">
                    <span id="section-preview-icon" class="mr-1.5">📋</span>
                    <span id="section-preview-name">新しい担当班</span>
                </span>
            </div>
        </div>

        <!-- 稼働区分選択 -->
        <div>
            <div class="font-bold text-slate-700 mb-1.5">稼働区分 <span class="text-red-600">*</span></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach(\App\Enums\SectionType::cases() as $case)
                    <label class="section-type-card flex items-start space-x-2.5 p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition select-none"
                        data-section-type-value="{{ $case->value }}">
                        <input type="radio" name="section_type" value="{{ $case->value }}"
                            class="section-type-radio mt-0.5 text-indigo-600 focus:ring-indigo-500"
                            {{ $case === \App\Enums\SectionType::FullDay ? 'checked' : '' }}>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 flex items-center space-x-1">
                                <span>{{ $case->icon() }}</span>
                                <span>{{ $case->label() }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 leading-snug mt-0.5">{{ $case->description() }}</div>
                        </div>
                    </label>
                @endforeach
            </div>
            <div id="section-form-type-lock-notice" class="hidden mt-2 p-2.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-bold">
                🔒 配下に子班を持つ親班として使用中のため、「個別時間帯担当」へ変更できません。
            </div>
        </div>

        <!-- 統括親班選択（2階層指揮系統） -->
        <div>
            <label for="section-form-parent-id" class="block font-bold text-slate-700 mb-1">
                🏛️ 統括親班（指揮系統・任意）
            </label>
            <div id="section-form-parent-select-wrap">
                <select id="section-form-parent-id" name="parent_section_id"
                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">なし（独立した親班として扱う）</option>
                    @foreach(($parentCandidates ?? collect()) as $candidate)
                        <option value="{{ $candidate->id }}">
                            {{ $candidate->presenter()->iconLabel() }} {{ $candidate->name }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500 mt-1">
                    終日担当のトップレベル班のみ親班として指定できます（最大2階層）。
                </p>
            </div>
            <div id="section-form-parent-locked-wrap" class="hidden p-2.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-bold">
                🔒 配下に子班があるため、他の親班配下へ変更できません。
            </div>
        </div>

        <!-- テーマカラー選択 -->
        <div>
            <div class="font-bold text-slate-700 mb-1.5">テーマカラー <span class="text-red-600">*</span></div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach($colorOptions as $colorKey => $colorLabel)
                    @php $palette = $colorPaletteMap[$colorKey] ?? $colorPaletteMap['slate']; @endphp
                    <label class="section-color-card relative flex items-center justify-between p-2 rounded-xl border cursor-pointer transition select-none hover:bg-slate-50 border-slate-200 bg-white"
                        data-color-key="{{ $colorKey }}"
                        data-badge-class="{{ $palette['badge'] }}">
                        <div class="flex items-center space-x-2 min-w-0">
                            <input type="radio" name="color" value="{{ $colorKey }}"
                                class="section-color-radio text-indigo-600 focus:ring-indigo-500"
                                {{ $colorKey === 'slate' ? 'checked' : '' }}>
                            <span class="w-3 h-3 rounded-full {{ $palette['dot'] }} shrink-0 border border-black/10"></span>
                            <span class="text-[11px] font-bold text-slate-700 truncate">{{ $colorLabel }}</span>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- アイコン（絵文字）選択 -->
        <div>
            <label for="section-form-icon" class="block font-bold text-slate-700 mb-1">
                アイコン絵文字
            </label>
            <div class="flex items-center space-x-2 mb-2">
                <input type="text" id="section-form-icon" name="icon" maxlength="50" value="📋"
                    class="w-24 px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-sm text-center text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <span class="text-[11px] text-slate-500">下のプリセットからワンクリック、または任意の絵文字を入力できます。</span>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach($emojiPresets as $emoji)
                    <button type="button"
                        class="btn-emoji-preset px-2 py-1 rounded-lg bg-slate-50 hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-sm transition cursor-pointer"
                        data-emoji="{{ $emoji }}">
                        {{ $emoji }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- 標準役割概要 -->
        <div>
            <label for="section-form-description" class="block font-bold text-slate-700 mb-1">
                標準役割概要・担当エリア
            </label>
            <textarea id="section-form-description" name="description" rows="3" maxlength="2000"
                placeholder="全運行日で共通するこの班の基本役割や管轄エリアを入力してください"
                class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>

        <!-- 本部フラグ・有効状態 -->
        <div class="pt-1 space-y-2">
            <div>
                <label class="inline-flex items-center space-x-2 cursor-pointer select-none">
                    <input type="hidden" name="is_headquarters" value="0">
                    <input type="checkbox" id="section-form-is-headquarters" name="is_headquarters" value="1"
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                    <span class="font-bold text-slate-700">🏛️ 本部（他班への応援メンバー供給元）</span>
                </label>
            </div>
            <div>
                <label class="inline-flex items-center space-x-2 cursor-pointer select-none">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" id="section-form-is-active" name="is_active" value="1" checked
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                    <span class="font-bold text-slate-700">有効な担当班として新規開催回次の候補に表示する</span>
                </label>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
            <x-ui.button variant="secondary" data-close-target="#modal-section-form">キャンセル</x-ui.button>
            <x-ui.button type="submit" variant="primary" id="section-form-submit-btn">保存する</x-ui.button>
        </div>
    </form>
</x-ui.modal>
