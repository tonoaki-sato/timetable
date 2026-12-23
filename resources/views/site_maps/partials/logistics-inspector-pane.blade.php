@php
    $dayPhases = $payload['day_phases'] ?? [];
    $directions = $payload['directions'] ?? [];
    $pointTypes = $payload['point_types'] ?? [];
    $locations = $payload['locations'] ?? [];
    $editionEquipments = $payload['edition_equipments'] ?? [];
    $hasEditionEquipments = (bool) ($payload['has_edition_equipments'] ?? false);
    $equipmentRequirementsUrl = $payload['equipment_requirements_url'] ?? route('equipments.requirements.index');
    $routeSwatches = ['#2563eb', '#dc2626', '#059669', '#d97706', '#7c3aed', '#0f172a'];
@endphp

<!-- 右ペイン: 搬入・搬出経路図 インスペクタ（経路基本属性＝上／従属資機材＝下） -->
<aside class="w-full lg:w-80 shrink-0 bg-white border border-slate-200 rounded-2xl shadow-xs flex flex-col overflow-hidden h-[78vh] min-h-[600px]">
    <div class="px-3 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between shrink-0">
        <span class="text-xs font-bold text-slate-800">🎛️ 経路・拠点インスペクタ</span>
        <span id="logistics-insp-badge" class="text-[10px] px-1.5 py-0.5 bg-slate-100 text-slate-600 rounded font-bold">未選択</span>
    </div>

    <!-- 未選択時: 全体サマリー -->
    <div id="logistics-insp-empty" class="flex-1 overflow-y-auto p-3 space-y-3 text-xs">
        <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
            <div class="font-bold text-slate-700">📊 経路図サマリー</div>
            <div class="flex justify-between items-baseline text-slate-700">
                <span>🛣️ 登録経路数:</span>
                <span id="logistics-sum-routes" class="font-bold font-mono text-indigo-700">0本</span>
            </div>
            <div class="flex justify-between items-baseline text-slate-700">
                <span>📍 拠点ポイント:</span>
                <span id="logistics-sum-points" class="font-bold font-mono text-slate-900">0箇所</span>
            </div>
            <div class="flex justify-between items-baseline text-slate-700">
                <span>💬 吹き出し・メモ:</span>
                <span id="logistics-sum-callouts" class="font-bold font-mono text-slate-900">0件</span>
            </div>
            <div class="flex justify-between items-baseline text-slate-700 pt-1 border-t border-slate-200/70">
                <span>📦 経路割当機材明細:</span>
                <span id="logistics-sum-equipment-lines" class="font-bold font-mono text-emerald-700">0件</span>
            </div>
        </div>

        <div class="p-2.5 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-1.5 text-[11px] text-indigo-900">
            <div class="font-bold">💡 作図のヒント</div>
            <ul class="list-disc list-inside space-y-1 text-indigo-800 leading-relaxed">
                <li>まず左ペイン「📍 拠点」から倉庫・駐車場などを配置すると、経路描画時に自動吸着＆端点追従します。</li>
                <li>「〰️ 経路描画 (R)」で連続クリック、`Shift`で45°/90°拘束、`Backspace`で1点戻せます。</li>
                <li>図面上の経路ラベルはドラッグ移動でき、複数経路の重なりを回避できます。</li>
                <li>搬入経路から「⇄ 逆ルート複製」で搬出経路を1クリック作成できます。</li>
            </ul>
        </div>
    </div>

    <!-- 経路選択時: 上段=経路基本属性 / 下段=従属移動機材 -->
    <div id="logistics-insp-route-form" class="hidden flex-1 flex-col min-h-0 overflow-hidden text-xs">
        <div class="flex-1 overflow-y-auto p-3 space-y-3">
            <!-- 上段: 経路の順番・クイックアクション -->
            <div class="p-2.5 bg-indigo-50/60 border border-indigo-200 rounded-xl space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center space-x-2 min-w-0">
                        <span id="insp-route-step-badge" class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-600 text-white font-mono font-bold text-xs shrink-0">1</span>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800">移動経路</div>
                            <div id="insp-route-vertex-count" class="text-[10px] text-slate-500 font-mono">頂点 2 点</div>
                        </div>
                    </div>
                    <button type="button" id="btn-logistics-route-append-vertex"
                        class="px-2 py-1 bg-white hover:bg-indigo-100 text-indigo-700 border border-indigo-300 rounded-lg text-[10px] font-bold transition cursor-pointer shrink-0"
                        title="地図をクリックして末尾に頂点を追加">
                        ＋ 頂点追加
                    </button>
                </div>
                <div class="grid grid-cols-3 gap-1">
                    <button type="button" id="btn-logistics-route-reverse-clone"
                        class="px-1.5 py-1 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-[10px] font-bold transition cursor-pointer"
                        title="頂点・発着・区分を反転し、積載機材もコピーして新しい経路を作成します">
                        ⇄ 逆ルート複製
                    </button>
                    <button type="button" id="btn-logistics-route-duplicate"
                        class="px-1.5 py-1 bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 rounded-lg text-[10px] font-bold transition cursor-pointer"
                        title="この経路と積載機材を複製します (Ctrl+D)">
                        📋 複製
                    </button>
                    <button type="button" id="btn-logistics-route-reset-label"
                        class="px-1.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[10px] font-bold transition cursor-pointer"
                        title="手動移動したラベル位置を経路の中点へ戻します">
                        🎯 ラベル戻す
                    </button>
                </div>
            </div>

            <div>
                <label for="insp-route-title" class="block text-[11px] font-bold text-slate-700 mb-1">経路名 / 工程タイトル <span class="text-red-500">*</span></label>
                <input type="text" id="insp-route-title" maxlength="100"
                    placeholder="例: 番所地下倉庫→税務署前P テント搬入"
                    class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="insp-route-direction" class="block text-[11px] font-bold text-slate-700 mb-1">経路区分</label>
                    <select id="insp-route-direction"
                        class="w-full px-2 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                        @foreach($directions as $dir)
                            <option value="{{ $dir['value'] }}" data-default-color="{{ $dir['default_color_hex'] }}">{{ $dir['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="insp-route-day-phase" class="block text-[11px] font-bold text-slate-700 mb-1">日程フェーズ</label>
                    <select id="insp-route-day-phase"
                        class="w-full px-2 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                        @foreach($dayPhases as $phase)
                            <option value="{{ $phase['value'] }}">{{ $phase['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="insp-route-start-time" class="block text-[10px] font-bold text-slate-600 mb-0.5">開始時刻</label>
                    <input type="text" id="insp-route-start-time" maxlength="10" placeholder="08:00"
                        class="w-full px-2 py-1 text-xs font-mono bg-white border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label for="insp-route-end-time" class="block text-[10px] font-bold text-slate-600 mb-0.5">終了時刻</label>
                    <input type="text" id="insp-route-end-time" maxlength="10" placeholder="09:00"
                        class="w-full px-2 py-1 text-xs font-mono bg-white border border-slate-300 rounded-lg">
                </div>
            </div>

            <div>
                <label for="insp-route-operator-label" class="block text-[10px] font-bold text-slate-600 mb-0.5">作業主体・立会（任意）</label>
                <input type="text" id="insp-route-operator-label" maxlength="60" list="logistics-operator-presets"
                    placeholder="例: 実行委員会 / イベント会社（立会）"
                    class="w-full px-2 py-1 text-xs bg-white border border-slate-300 rounded-lg">
                <datalist id="logistics-operator-presets">
                    <option value="実行委員会">
                    <option value="イベント会社">
                    <option value="イベント会社（スタッフ立会）">
                    <option value="担当班">
                </datalist>
            </div>

            <div>
                <label for="insp-route-timing-note" class="block text-[10px] font-bold text-slate-600 mb-0.5">タイミング補足</label>
                <input type="text" id="insp-route-timing-note" maxlength="120" placeholder="例: 開場前完了厳守 / 車両進入不可"
                    class="w-full px-2 py-1 text-xs bg-white border border-slate-300 rounded-lg">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="insp-route-from-point" class="block text-[10px] font-bold text-slate-600 mb-0.5">出発ポイント</label>
                    <select id="insp-route-from-point"
                        class="w-full px-2 py-1 text-xs bg-white border border-slate-300 rounded-lg">
                        <option value="">（指定なし）</option>
                    </select>
                </div>
                <div>
                    <label for="insp-route-to-point" class="block text-[10px] font-bold text-slate-600 mb-0.5">到着ポイント</label>
                    <select id="insp-route-to-point"
                        class="w-full px-2 py-1 text-xs bg-white border border-slate-300 rounded-lg">
                        <option value="">（指定なし）</option>
                    </select>
                </div>
            </div>

            <!-- 線色・線種・太さ -->
            <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="insp-route-color" class="text-[11px] font-bold text-slate-700">線色</label>
                    <div class="flex items-center space-x-1">
                        @foreach($routeSwatches as $hex)
                            <button type="button"
                                data-route-color="{{ $hex }}"
                                data-color-hex="{{ $hex }}"
                                class="insp-route-swatch logistics-swatch w-5 h-5 rounded-md border border-slate-300 cursor-pointer"
                                title="{{ $hex }}"></button>
                        @endforeach
                        <input type="color" id="insp-route-color" value="#2563eb"
                            class="w-7 h-6 p-0.5 bg-white border border-slate-300 rounded cursor-pointer">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="insp-route-stroke-style" class="block text-[10px] font-bold text-slate-600 mb-0.5">線種</label>
                        <select id="insp-route-stroke-style"
                            class="w-full px-2 py-1 text-xs bg-white border border-slate-300 rounded-lg">
                            <option value="solid">実線 (搬入推奨)</option>
                            <option value="dashed">破線 (搬出/迂回推奨)</option>
                            <option value="dotted">点線 (会場内移動)</option>
                        </select>
                    </div>
                    <div>
                        <label for="insp-route-stroke-width" class="block text-[10px] font-bold text-slate-600 mb-0.5">線幅 (pt)</label>
                        <input type="number" id="insp-route-stroke-width" min="0.5" max="10" step="0.5"
                            class="w-full px-2 py-1 text-xs font-mono bg-white border border-slate-300 rounded-lg">
                    </div>
                </div>
            </div>

            <div>
                <label for="insp-route-notes" class="block text-[10px] font-bold text-slate-600 mb-0.5">注意点・申し送りメモ</label>
                <textarea id="insp-route-notes" rows="2" placeholder="車両条件・誘導員配置・段差注意など"
                    class="w-full px-2 py-1 text-xs bg-white border border-slate-300 rounded-lg"></textarea>
            </div>

            <!-- 下段: 経路に従属する移動資機材（選択機材＋数量＋メモ） -->
            <div class="pt-3 border-t-2 border-slate-200 space-y-2" id="insp-route-equipments-section">
                <div class="flex items-center justify-between">
                    <div class="font-bold text-slate-800 flex items-center space-x-1">
                        <span>📦</span>
                        <span>この経路で運ぶ資機材</span>
                    </div>
                    <label class="inline-flex items-center space-x-1 text-[10px] text-slate-600 cursor-pointer select-none">
                        <input type="checkbox" id="insp-route-eq-show-all" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>全機材表示</span>
                    </label>
                </div>

                @if(! $hasEditionEquipments)
                    <div class="p-2 bg-amber-50 border border-amber-200 rounded-lg text-[10px] text-amber-900">
                        年次必要数が未登録のため、「全機材表示」をONにすると全機材マスターから選択できます。
                        <a href="{{ $equipmentRequirementsUrl }}" class="font-bold text-indigo-700 hover:underline ml-1">年次必要数へ →</a>
                    </div>
                @endif

                <div id="insp-route-storage-eq-quick" class="hidden p-2 bg-teal-50/60 border border-teal-200 rounded-lg space-y-1"></div>

                <div id="insp-route-equipments-rows" class="space-y-1.5"></div>

                <div class="p-2 bg-slate-50 border border-slate-200 rounded-lg space-y-1.5">
                    <div class="flex items-center justify-between gap-1">
                        <label for="insp-route-eq-search" class="text-[10px] font-bold text-slate-600">機材を追加</label>
                        <div class="flex items-center gap-0.5 text-[9px] font-bold" id="insp-route-eq-type-filters">
                            <button type="button" data-eq-type="all" class="insp-eq-type-chip px-1.5 py-0.5 rounded bg-indigo-600 text-white cursor-pointer">全</button>
                            <button type="button" data-eq-type="committee" class="insp-eq-type-chip px-1.5 py-0.5 rounded bg-white text-slate-600 border border-slate-200 cursor-pointer">委員会</button>
                            <button type="button" data-eq-type="rental" class="insp-eq-type-chip px-1.5 py-0.5 rounded bg-white text-slate-600 border border-slate-200 cursor-pointer">レンタル</button>
                            <button type="button" data-eq-type="personal" class="insp-eq-type-chip px-1.5 py-0.5 rounded bg-white text-slate-600 border border-slate-200 cursor-pointer">個人</button>
                        </div>
                    </div>
                    <input type="search" id="insp-route-eq-search" placeholder="機材名で絞り込み..."
                        class="w-full px-2 py-1 text-[11px] bg-white border border-slate-300 rounded-md">
                    <div class="flex items-center gap-1.5">
                        <select id="insp-route-eq-add-select"
                            class="flex-1 min-w-0 px-2 py-1 text-[11px] bg-white border border-slate-300 rounded-md">
                            <option value="">-- 資機材を選択 --</option>
                            @foreach($editionEquipments as $eq)
                                <option value="{{ $eq['equipment_id'] }}"
                                    data-name="{{ $eq['name'] }}"
                                    data-unit="{{ $eq['unit'] }}"
                                    data-required-qty="{{ $eq['required_quantity'] }}">
                                    {{ $eq['name'] }} (必要: {{ $eq['required_quantity'] }}{{ $eq['unit'] }})
                                </option>
                            @endforeach
                        </select>
                        <input type="number" id="insp-route-eq-add-qty" min="1" max="99999" value="1"
                            class="w-16 px-1.5 py-1 text-[11px] font-mono bg-white border border-slate-300 rounded-md text-right"
                            title="この経路で移動する数量">
                        <button type="button" id="btn-route-eq-add"
                            class="px-2 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md text-[11px] font-bold cursor-pointer shrink-0">
                            追加
                        </button>
                    </div>
                </div>
            </div>

            <button type="button" id="btn-logistics-route-add-callout"
                class="w-full py-1.5 px-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg text-xs font-bold transition cursor-pointer">
                💬 この経路に吹き出しを追加
            </button>
        </div>

        <div class="p-3 border-t border-slate-200 bg-slate-50 shrink-0">
            <button type="button" id="btn-logistics-route-delete"
                class="w-full py-1.5 px-3 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-xl font-bold transition cursor-pointer">
                🗑️ この経路を削除
            </button>
        </div>
    </div>

    <!-- 拠点ポイント選択時 -->
    <div id="logistics-insp-point-form" class="hidden flex-1 flex-col min-h-0 overflow-hidden text-xs">
        <div class="flex-1 overflow-y-auto p-3 space-y-3">
            <div class="p-2 bg-amber-50/70 border border-amber-200 rounded-lg font-bold text-slate-800">
                📍 拠点ポイント
            </div>

            <div>
                <label for="insp-point-type" class="block text-[11px] font-bold text-slate-700 mb-1">ポイント種別</label>
                <select id="insp-point-type" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                    @foreach($pointTypes as $pt)
                        <option value="{{ $pt['value'] }}" data-default-color="{{ $pt['default_color_hex'] }}">
                            {{ $pt['icon'] }} {{ $pt['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="insp-point-label" class="block text-[11px] font-bold text-slate-700 mb-1">拠点名 <span class="text-red-500">*</span></label>
                <input type="text" id="insp-point-label" maxlength="100"
                    class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
            </div>

            <div>
                <label for="insp-point-location" class="block text-[11px] font-bold text-slate-700 mb-1">既存ロケーション紐づけ（任意）</label>
                <select id="insp-point-location" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg">
                    <option value="">（紐づけなし）</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc['id'] }}">{{ $loc['name'] }}</option>
                    @endforeach
                </select>
            </div>

            <div id="insp-point-location-info" class="hidden p-2.5 bg-teal-50/70 border border-teal-200 rounded-xl space-y-1 text-[11px] text-teal-950"></div>

            <div class="flex items-center justify-between gap-2">
                <label for="insp-point-color" class="text-[11px] font-bold text-slate-700">マーカー色</label>
                <input type="color" id="insp-point-color" value="#d97706"
                    class="w-10 h-7 p-0.5 bg-white border border-slate-300 rounded cursor-pointer">
            </div>

            <div>
                <label for="insp-point-notes" class="block text-[11px] font-bold text-slate-700 mb-1">メモ</label>
                <textarea id="insp-point-notes" rows="2" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg"></textarea>
            </div>

            <button type="button" id="btn-logistics-point-add-callout"
                class="w-full py-1.5 px-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg text-xs font-bold transition cursor-pointer">
                💬 この拠点に吹き出しを追加
            </button>
        </div>

        <div class="p-3 border-t border-slate-200 bg-slate-50 shrink-0">
            <button type="button" id="btn-logistics-point-delete"
                class="w-full py-1.5 px-3 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-xl font-bold transition cursor-pointer">
                🗑️ このポイントを削除
            </button>
        </div>
    </div>

    <!-- 吹き出し・独立メモ選択時 -->
    <div id="logistics-insp-callout-form" class="hidden flex-1 flex flex-col min-h-0 overflow-hidden text-xs">
        @include('site_maps.partials.callout-inspector-form')
    </div>
</aside>
