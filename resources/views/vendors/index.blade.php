<x-layouts.app title="出展・出店者マスター">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-3.5">

        <!-- ページヘッダー -->
        <x-page-header
            title="出展・出店者マスター"
            icon="🎪"
            description="ござ市・特設企画・協賛ブース等の永続出店者台帳、開催回別評価（○/●/★）、相性NG・隣接希望を管理します。">
            <x-slot:breadcrumbs>
                <span class="text-slate-500">🗂️ マスター管理</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700 font-bold truncate">🎪 出展・出店者マスター</span>
            </x-slot:breadcrumbs>

            <x-slot:actions>
                @if($canViewSensitive)
                    <x-ui.button variant="header-action" :href="route('vendors.export-csv')" title="出展・出店者一覧をCSVダウンロード">
                        <span>📥</span>
                        <span>CSV出力</span>
                    </x-ui.button>
                @endif
                @can('create', App\Models\Vendor::class)
                    <x-ui.button variant="header-action" id="btn-open-vendor-csv-import" data-toggle-target="#vendorCsvImportModal" title="CSVファイルから一括取り込み">
                        <span>📤</span>
                        <span>CSV取込</span>
                    </x-ui.button>
                    <x-ui.button variant="header-action" id="btn-open-create-vendor" data-store-url="{{ route('vendors.store') }}">
                        <span>➕</span>
                        <span>新規登録</span>
                    </x-ui.button>
                @endcan
            </x-slot:actions>
        </x-page-header>

        @php
            $vendorMasterTabs = [
                ['key' => 'vendors', 'label' => '出展・出店者マスター', 'icon' => '🏪', 'url' => route('vendors.index')],
            ];
            if (auth()->user()?->can('viewAny', App\Models\GozaFeeMaster::class)) {
                $vendorMasterTabs[] = ['key' => 'goza-pricing', 'label' => '料金・貸出単価設定', 'icon' => '💴', 'url' => route('goza.pricing.index')];
            }
        @endphp
        <x-section-tabs label="出店者・料金設定セクション" active="vendors" :tabs="$vendorMasterTabs" />

        <x-ui.validation-errors title="CSV取り込みまたは入力内容にエラーがあります。" />

        <!-- 検索・トグル絞り込みバー -->
        @php
            $activeMemberType = $filter->memberType ?? '';
        @endphp
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs">
            <form id="vendor-filter-form" method="GET" action="{{ route('vendors.index') }}" class="space-y-2.5">
                <input type="hidden" name="member_type" id="vendor-filter-member-type" value="{{ $activeMemberType }}">
                @if(request('sort'))
                    <input type="hidden" name="sort" value="{{ request('sort') }}">
                @endif
                @if(request('direction'))
                    <input type="hidden" name="direction" value="{{ request('direction') }}">
                @endif

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="relative flex-1 max-w-md">
                        <label for="vendor-filter-search" class="sr-only">フリーワード検索</label>
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none">🔍</span>
                        <input type="search"
                            id="vendor-filter-search"
                            name="search"
                            value="{{ $filter->search ?? '' }}"
                            placeholder="屋号・よみ・担当者・連絡先・目印..."
                            class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="text-[11px] text-slate-500 font-mono shrink-0">
                        全 <span class="font-bold text-slate-700">{{ $vendors->total() }}</span> 件中
                        {{ $vendors->firstItem() ?? 0 }}〜{{ $vendors->lastItem() ?? 0 }} 件
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 text-xs pt-2 border-t border-slate-200/70" role="group" aria-label="区分で絞り込み">
                    <span class="text-[11px] font-bold text-slate-600 mr-0.5">区分:</span>
                    <button type="button"
                        data-filter-member-type=""
                        aria-pressed="{{ $activeMemberType === '' ? 'true' : 'false' }}"
                        class="vendor-member-type-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $activeMemberType === '' ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                        すべて（{{ $memberTypeCounts['all'] ?? $vendors->total() }}）
                    </button>
                    @foreach(\App\Enums\Goza\GozaMemberType::cases() as $mCase)
                        @php
                            $isMemberTypeActive = $activeMemberType === $mCase->value;
                        @endphp
                        <button type="button"
                            data-filter-member-type="{{ $mCase->value }}"
                            aria-pressed="{{ $isMemberTypeActive ? 'true' : 'false' }}"
                            class="vendor-member-type-filter-btn px-2.5 py-1 rounded-lg font-bold border transition cursor-pointer {{ $isMemberTypeActive ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-300 hover:bg-indigo-50' }}">
                            {{ $mCase->label() }}（{{ $memberTypeCounts[$mCase->value] ?? 0 }}）
                        </button>
                    @endforeach
                </div>
            </form>
        </div>

        <!-- データテーブル -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                            <x-ui.sortable-th column="name" label="出展・出店者名" defaultSort="id" class="py-2.5 px-3" />
                            <x-ui.sortable-th column="member_type" label="区分" defaultSort="id" class="py-2.5 px-3" />
                            <x-ui.sortable-th column="contact_person" label="窓口担当者" defaultSort="id" class="py-2.5 px-3" />
                            <x-ui.sortable-th column="contact" label="連絡先" defaultSort="id" class="py-2.5 px-3" />
                            @if($canViewSensitive)
                                <th class="py-2.5 px-3 whitespace-nowrap">評価 / 相性</th>
                            @endif
                            <th class="py-2.5 px-3 whitespace-nowrap">特記事項・備考</th>
                            <th class="py-2.5 px-3 text-right whitespace-nowrap">操作</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($vendors as $vendor)
                            @php
                                $presenter = $vendor->presenter();
                                $payloadJson = json_encode($presenter->toModalPayload($canViewSensitive), JSON_UNESCAPED_UNICODE);
                                $latestEval = $canViewSensitive ? $presenter->latestEvaluation() : null;
                                $relationCount = $canViewSensitive ? ($vendor->relations->count() + $vendor->inverseRelations->count()) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition">
                                <!-- 名前（詳細モーダル起動） -->
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5 whitespace-nowrap">
                                        <button type="button"
                                            class="btn-view-vendor font-bold text-slate-800 hover:text-indigo-600 hover:underline transition cursor-pointer text-left truncate max-w-[200px]"
                                            title="{{ $vendor->name }}"
                                            data-vendor="{{ $payloadJson }}"
                                            data-vendor-id="{{ $vendor->id }}"
                                            data-vendor-name="{{ $vendor->name }}"
                                            data-contact-person="{{ $canViewSensitive ? ($vendor->contact_person ?? '') : '' }}"
                                            data-contact="{{ $canViewSensitive ? ($vendor->contact ?? '') : '' }}"
                                            data-notes="{{ $canViewSensitive ? ($vendor->notes ?? '') : '' }}">
                                            {{ $vendor->name }}
                                        </button>
                                        @if($canViewSensitive && $vendor->is_watchlisted)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-50 text-red-700 border border-red-200 shrink-0">★ 要注意</span>
                                        @endif
                                        @if($vendor->is_roadside)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0"
                                                title="{{ $vendor->roadside_landmark ? '沿道: '.$vendor->roadside_landmark : '商店街沿道店舗' }}">
                                                🏪 沿道
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- 区分 -->
                                <td class="py-2.5 px-3 whitespace-nowrap text-slate-700 font-medium">
                                    {{ $vendor->member_type_enum->shortLabel() }}
                                </td>

                                <!-- 担当者 -->
                                <td class="py-2.5 px-3 whitespace-nowrap text-slate-700 max-w-[120px] truncate" title="{{ $canViewSensitive ? ($vendor->contact_person ?: '') : '' }}">
                                    {{ $canViewSensitive ? ($vendor->contact_person ?: '—') : '非公開' }}
                                </td>

                                <!-- 連絡先 -->
                                <td class="py-2.5 px-3 whitespace-nowrap text-slate-700">
                                    @if($canViewSensitive)
                                        @if($vendor->contact_method_enum === \App\Enums\Goza\GozaContactMethod::Email && filled($vendor->email))
                                            <span class="font-mono inline-block max-w-[220px] truncate align-middle" title="{{ $vendor->email }}{{ $vendor->contact ? ' / '.$vendor->contact : '' }}">✉️ {{ $vendor->email }}</span>
                                        @elseif($vendor->contact_method_enum === \App\Enums\Goza\GozaContactMethod::PhoneOnly)
                                            <span class="font-mono">📞 {{ $vendor->contact ?: '—' }}</span>
                                        @elseif($vendor->contact_method_enum === \App\Enums\Goza\GozaContactMethod::Fax)
                                            <span class="font-mono">📠 {{ $vendor->contact ?: '—' }}</span>
                                        @else
                                            <span class="font-mono">{{ $vendor->contact ?: '—' }}</span>
                                        @endif
                                    @else
                                        <span class="text-slate-400">非公開</span>
                                    @endif
                                </td>

                                <!-- 評価・相性（operator以上のみ） -->
                                @if($canViewSensitive)
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <div class="inline-flex items-center space-x-1">
                                            @if($latestEval)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $latestEval->grade_enum->badgeClasses() }}">
                                                    {{ $latestEval->grade_enum->symbol() }} {{ $latestEval->festivalEdition?->year ?? '' }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">評価なし</span>
                                            @endif
                                            @if($relationCount > 0)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                                    関係 {{ $relationCount }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                @endif

                                <!-- 備考 -->
                                <td class="py-2.5 px-3 text-slate-600 max-w-[160px] truncate whitespace-nowrap" title="{{ $canViewSensitive ? $vendor->notes : '' }}">
                                    {{ $canViewSensitive ? ($vendor->notes ?: '—') : '—' }}
                                </td>

                                <!-- 操作 -->
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center space-x-1.5">
                                        @can('update', $vendor)
                                            <button type="button"
                                                class="btn-edit-vendor inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                title="出展者を編集"
                                                data-vendor="{{ $payloadJson }}"
                                                data-vendor-id="{{ $vendor->id }}"
                                                data-update-url="{{ route('vendors.update', $vendor) }}"
                                                data-name="{{ $vendor->name }}"
                                                data-contact-person="{{ $vendor->contact_person ?? '' }}"
                                                data-contact="{{ $vendor->contact ?? '' }}"
                                                data-notes="{{ $vendor->notes ?? '' }}">
                                                <span>✏️</span>
                                                <span>編集</span>
                                            </button>
                                        @endcan

                                        @can('delete', $vendor)
                                            <form method="POST" action="{{ route('vendors.destroy', $vendor) }}" class="inline-block form-delete-vendor">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                    class="btn-delete-vendor inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                                    title="出展者を削除"
                                                    data-vendor-name="{{ $vendor->name }}">
                                                    <span>🗑️</span>
                                                    <span>削除</span>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canViewSensitive ? 7 : 6 }}" class="py-8 text-center text-slate-400">
                                    出展・出店者が登録されていません。
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- ページネーション -->
            @if($vendors->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                    {{ $vendors->links() }}
                </div>
            @endif
        </div>

    </div>

    <!-- 1. 閲覧・評価・相性管理 詳細モーダル (SC-VENDOR-DETAIL) -->
    <div id="modal-vendor-detail" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true"
        data-csrf="{{ csrf_token() }}">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative flex flex-col max-h-[calc(100vh-2rem)] sm:max-h-[calc(100vh-4rem)] transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:w-full sm:max-w-2xl border border-slate-200">
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60 shrink-0">
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">🎪</span>
                        <h3 class="text-sm font-bold text-slate-800" id="detail-modal-title">出展・出店者詳細</h3>
                    </div>
                    <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 transition cursor-pointer p-1">
                        ✕
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4 text-xs flex-1 min-h-0 overflow-y-auto">
                    <!-- 基本情報 -->
                    <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <span class="text-slate-400 block text-[11px]">出展者名（屋号）</span>
                            <span class="text-slate-900 font-bold text-sm" id="detail-vendor-name"></span>
                            <span class="text-slate-500 text-[11px] block" id="detail-vendor-kana"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">会員区分 / 沿道</span>
                            <span class="text-slate-800 font-bold" id="detail-member-roadside"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">窓口担当者</span>
                            <span class="text-slate-800" id="detail-contact-person"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[11px]">連絡先 / メール / 優先手段</span>
                            <span class="text-slate-800 font-mono block" id="detail-contact"></span>
                            <span class="text-slate-600 font-mono text-[11px] block" id="detail-email"></span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-slate-400 block text-[11px]">住所</span>
                            <span class="text-slate-700" id="detail-address"></span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-slate-400 block text-[11px]">恒久特記事項</span>
                            <span class="text-slate-700 whitespace-pre-wrap" id="detail-notes"></span>
                        </div>
                    </div>

                    @if($canViewSensitive)
                        <!-- 開催回別評価履歴 -->
                        <div class="border border-slate-200 rounded-xl p-3.5 space-y-3">
                            <h4 class="font-bold text-slate-800">⭐ 開催回別 評価履歴（○ / ● / ★）</h4>
                            <div id="detail-evaluations-list" class="space-y-2"></div>

                            <form id="form-vendor-evaluation" method="POST" action="" class="pt-2 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                @csrf
                                <select name="festival_edition_id" required class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                    @foreach($editions as $ed)
                                        <option value="{{ $ed->id }}">{{ $ed->name }}</option>
                                    @endforeach
                                </select>
                                <select name="grade" required class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                    @foreach(\App\Enums\Goza\GozaEvaluationGrade::cases() as $gradeCase)
                                        <option value="{{ $gradeCase->value }}">{{ $gradeCase->label() }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="issue_tags" placeholder="タグ(カンマ区切り: 越境,ゴミ等)" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                <input type="text" name="notes" placeholder="評価メモ（次回審査の参照用）" class="sm:col-span-2 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold cursor-pointer">評価を保存</button>
                            </form>
                        </div>

                        <!-- 相性NG・隣接希望 -->
                        <div class="border border-slate-200 rounded-xl p-3.5 space-y-3">
                            <h4 class="font-bold text-slate-800">🤝 相性NG（離す）・隣接希望ペア</h4>
                            <div id="detail-relations-list" class="space-y-2"></div>

                            <form id="form-vendor-relation" method="POST" action="" class="pt-2 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-2">
                                @csrf
                                <select name="related_vendor_id" id="relation_related_vendor_id" required class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                    <option value="">相手の出店者を選択...</option>
                                    @foreach($allVendors as $otherVendor)
                                        <option value="{{ $otherVendor->id }}">{{ $otherVendor->name }}</option>
                                    @endforeach
                                </select>
                                <select name="relation_type" required class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                    @foreach(\App\Enums\Goza\GozaVendorRelationType::cases() as $relCase)
                                        <option value="{{ $relCase->value }}">{{ $relCase->label() }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="reason" placeholder="理由メモ（配置警告に表示）" class="sm:col-span-2 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs">
                                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold cursor-pointer">関係を追加</button>
                            </form>
                        </div>
                    @endif
                </div>

                <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex justify-end shrink-0">
                    <button type="button" class="btn-close-modal px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs">
                        閉じる
                    </button>
                </div>
            </div>
        </div>
    </div>

    @can('create', App\Models\Vendor::class)
    <!-- 2. 出展・出店者 登録・編集モーダル (SC-VENDOR-FORM) -->
    <div id="modal-vendor-form" class="hidden fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity modal-backdrop"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative flex flex-col max-h-[calc(100vh-2rem)] transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:w-full sm:max-w-lg border border-slate-200">
                <form id="form-vendor-mutation" method="POST" action="{{ route('vendors.store') }}" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    <input type="hidden" name="_method" id="form-method" value="POST">

                    <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60 shrink-0">
                        <div class="flex items-center space-x-2">
                            <span class="text-xl">✏️</span>
                            <h3 class="text-sm font-bold text-slate-800" id="form-modal-title">出展・出店者の新規登録</h3>
                        </div>
                        <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 transition cursor-pointer p-1">
                            ✕
                        </button>
                    </div>

                    <div class="p-4 sm:p-5 space-y-3.5 text-xs flex-1 min-h-0 overflow-y-auto">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="vendor_name" class="block font-bold text-slate-700 mb-1">
                                    出展・出店者名・屋号 <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="name" id="vendor_name" required placeholder="例: 水浅青果"
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                            </div>
                            <div>
                                <label for="vendor_name_kana" class="block font-bold text-slate-700 mb-1">よみ（カナ）</label>
                                <input type="text" name="name_kana" id="vendor_name_kana" placeholder="例: ミズアサセイカ"
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="vendor_member_type" class="block font-bold text-slate-700 mb-1">会員区分</label>
                                <select name="member_type" id="vendor_member_type" class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                                    @foreach(\App\Enums\Goza\GozaMemberType::cases() as $mCase)
                                        <option value="{{ $mCase->value }}">{{ $mCase->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="vendor_contact_method" class="block font-bold text-slate-700 mb-1">優先連絡手段</label>
                                <select name="contact_method" id="vendor_contact_method" class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                                    @foreach(\App\Enums\Goza\GozaContactMethod::cases() as $cCase)
                                        <option value="{{ $cCase->value }}">{{ $cCase->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="vendor_contact_person" class="block font-bold text-slate-700 mb-1">窓口担当者名・代表者名</label>
                                <input type="text" name="contact_person" id="vendor_contact_person" placeholder="例: 水浅 太郎"
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                            </div>
                            <div>
                                <label for="vendor_contact" class="block font-bold text-slate-700 mb-1">連絡先（電話番号等）</label>
                                <input type="text" name="contact" id="vendor_contact" placeholder="例: 090-1234-5678"
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="vendor_email" class="block font-bold text-slate-700 mb-1">メールアドレス</label>
                                <input type="email" name="email" id="vendor_email" placeholder="example@example.jp"
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                            </div>
                            <div>
                                <label for="vendor_roadside_landmark" class="block font-bold text-slate-700 mb-1">沿道位置目安</label>
                                <input type="text" name="roadside_landmark" id="vendor_roadside_landmark" placeholder="例: ○○ビル前"
                                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                            </div>
                        </div>

                        <div>
                            <label for="vendor_address" class="block font-bold text-slate-700 mb-1">住所</label>
                            <input type="text" name="address" id="vendor_address" placeholder="例: 横浜市保土ケ谷区..."
                                class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800">
                        </div>

                        <div class="flex flex-wrap items-center gap-4">
                            <label class="inline-flex items-center space-x-1.5 cursor-pointer">
                                <input type="checkbox" name="is_roadside" id="vendor_is_roadside" value="1" class="rounded border-slate-300 text-indigo-600">
                                <span class="font-bold text-slate-700">商店街沿道店舗（自店舗前優先）</span>
                            </label>
                            @can('manageWatchlist', App\Models\Vendor::class)
                                <label class="inline-flex items-center space-x-1.5 cursor-pointer">
                                    <input type="checkbox" name="is_watchlisted" id="vendor_is_watchlisted" value="1" class="rounded border-slate-300 text-red-600">
                                    <span class="font-bold text-red-700">★ 要注意・出禁フラグ</span>
                                </label>
                            @endcan
                        </div>

                        <div>
                            <label for="vendor_notes" class="block font-bold text-slate-700 mb-1">恒久特記事項・備考</label>
                            <textarea name="notes" id="vendor_notes" rows="2" placeholder="搬入車両情報、過去の申し送りなど"
                                class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800"></textarea>
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2 shrink-0">
                        <button type="button" class="btn-close-modal px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs">
                            キャンセル
                        </button>
                        <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition cursor-pointer shadow-2xs">
                            💾 保存する
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- CSVインポートモーダル -->
    <div id="vendorCsvImportModal"
        class="hidden fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="vendor-csv-modal-title">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" data-close-target="#vendorCsvImportModal"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative bg-white rounded-2xl max-w-lg w-full shadow-xl border border-slate-200 overflow-hidden">
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h3 id="vendor-csv-modal-title" class="text-sm font-bold text-slate-900 flex items-center space-x-1.5">
                        <span>📤</span>
                        <span>出展・出店者 CSV一括取込</span>
                    </h3>
                    <button type="button" data-close-target="#vendorCsvImportModal" class="text-slate-400 hover:text-slate-600 font-bold text-sm cursor-pointer">✕</button>
                </div>

                <form method="POST" action="{{ route('vendors.import-csv') }}" enctype="multipart/form-data" class="p-4 space-y-3 text-xs">
                    @csrf
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-[11px] text-slate-600 space-y-1">
                        <p class="font-bold text-slate-700">対応列フォーマット (UTF-8 / Shift-JIS):</p>
                        <p class="font-mono text-[10px]">ID, 出展・出店者名(必須), 窓口担当者, 連絡先, 特記事項・備考</p>
                        <p>※既存のIDまたは同名の出展者がある場合は上書き更新、それ以外は新規登録されます。</p>
                    </div>

                    <div>
                        <label for="vendor_csv_file" class="block font-bold text-slate-700 mb-1">
                            CSVファイル選択 <span class="text-red-500">*</span>
                        </label>
                        <input type="file" id="vendor_csv_file" name="csv_file" accept=".csv,text/csv" required
                            class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-end space-x-2">
                        <button type="button" data-close-target="#vendorCsvImportModal" class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-lg text-xs font-bold transition cursor-pointer">
                            キャンセル
                        </button>
                        <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition cursor-pointer shadow-xs">
                            📤 取り込み実行
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan

    @vite(['resources/js/vendors.js'])
</x-layouts.app>
