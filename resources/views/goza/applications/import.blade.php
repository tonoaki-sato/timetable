<x-layouts.app title="28項目Web申込CSV取込＆クレンジング">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 space-y-4">

    <x-page-header
        title="28項目 Web申込CSV取込＆クレンジング"
        icon="📤"
        description="外部Web申込サイトから出力した28項目CSVを取り込み、重複防止・テスト除外・誤入力検知・既存出店者名寄せを行って一括登録します。">
        <x-slot:breadcrumbs>
            <span class="text-slate-500">🎪 ござ市</span>
            <span class="text-slate-300">/</span>
            <a href="{{ route('goza.applications.index') }}" class="text-slate-500 hover:text-indigo-600">📝 申込一覧</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-700 font-bold truncate">📤 28項目CSV取込</span>
        </x-slot:breadcrumbs>

        <x-slot:actions>
            <x-ui.button variant="header-action" :href="route('goza.applications.index')">
                <span>📋</span>
                <span>申込一覧へ戻る</span>
            </x-ui.button>
        </x-slot:actions>
    </x-page-header>

    <x-ui.validation-errors title="CSV取り込み検証エラーがあります（セキュリティ検査により拒否された行または列を確認してください）。" />

    <!-- 1. CSVアップロードカード -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs space-y-3">
        <form method="POST" action="{{ route('goza.applications.import.preview') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
            @csrf
            <div class="md:col-span-4">
                <label for="csv_festival_edition_id" class="block font-bold text-slate-700 mb-1">取込先の開催回次 <span class="text-red-500">*</span></label>
                <select id="csv_festival_edition_id" name="festival_edition_id" required class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800">
                    @foreach($editions as $ed)
                        <option value="{{ $ed->id }}" {{ (int) $selectedEditionId === (int) $ed->id ? 'selected' : '' }}>{{ $ed->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-6">
                <label for="goza_web_csv_file" class="block font-bold text-slate-700 mb-1">28項目CSVファイル選択（UTF-8 BOM / Shift-JIS） <span class="text-red-500">*</span></label>
                <input type="file" id="goza_web_csv_file" name="csv_file" accept=".csv,text/csv" required
                    class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 cursor-pointer">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition cursor-pointer shadow-xs">
                    🔍 解析プレビュー
                </button>
            </div>
        </form>
        <div class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg p-2.5">
            対応列: <span class="font-mono text-[10px]">ID, 申込日時, 種別, 区分, 出店責任者, 屋号, 住所, 電話, メール, 代理者, 出店予定人数, 参加者名簿提出済み, 参加者氏名, 紹介者, 店舗種類, 品目, 詳細説明, 加熱機器, 区画数, タープテント, ウエイト, 机, 椅子, 出店料小計, レンタル小計, 合計金額, ご相談メモ, 確認済み</span>
            <span class="block mt-1">※ 共通CSVセキュリティ基盤により、数式インジェクション・HTML混入・バイナリ/NULLバイト偽装・CSVボムを自動遮断します。</span>
        </div>
    </div>

    <!-- 2. プレビュー＆クレンジング一覧 -->
    @if($previewToken && count($previewRows) > 0)
        <form id="form-goza-csv-commit" method="POST" action="{{ route('goza.applications.import.commit') }}" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
            @csrf
            <input type="hidden" name="preview_token" value="{{ $previewToken }}">

            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-bold text-slate-800">
                    プレビュー結果（{{ count($previewRows) }} 件）— 重複・テスト候補・警告を確認してください
                </div>
                <button type="submit" class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition cursor-pointer shadow-xs">
                    ✅ 確認して一括確定登録する
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                        <tr>
                            <th class="px-3 py-2">行 / 外部ID</th>
                            <th class="px-3 py-2">屋号 / 責任者</th>
                            <th class="px-3 py-2">区分・備品・計算額</th>
                            <th class="px-3 py-2">警告・クレンジング検知</th>
                            <th class="px-3 py-2">名寄せ出店者</th>
                            <th class="px-3 py-2">取込方針</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($previewRows as $row)
                            <tr class="{{ $row['is_duplicate'] ? 'bg-slate-100/70' : ($row['is_test_candidate'] ? 'bg-amber-50/40' : '') }}">
                                <td class="px-3 py-2.5 whitespace-nowrap font-mono">
                                    <div class="font-bold text-slate-800">{{ $row['line_number'] }}行目</div>
                                    <div class="text-[11px] text-slate-500">ID: {{ $row['external_csv_id'] ?: '—' }} ({{ $row['source_label'] }})</div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="font-bold text-slate-900">{{ $row['vendor_name'] }}</div>
                                    <div class="text-[11px] text-slate-600">{{ $row['contact_person'] ?: '—' }} / {{ $row['phone'] ?: '電話空欄' }}</div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="font-medium text-slate-800">{{ $row['member_type_label'] }} / {{ $row['booth_category_label'] }} ({{ $row['booth_units'] }}区画)</div>
                                    <div class="text-[10px] font-mono text-slate-500 mt-0.5">
                                        テント{{ $row['tarp_qty'] }} / ウエイト{{ $row['weight_qty'] }} / 机{{ $row['table_qty'] }} / 椅子{{ $row['chair_qty'] }}
                                        | 再計算 {{ number_format($row['calculated_total_fee']) }}円
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 space-y-1">
                                    @if($row['is_test_candidate'])
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">🧪 テスト申込候補</span>
                                    @endif
                                    @foreach($row['warnings'] as $warning)
                                        <div class="text-[11px] text-red-700 font-medium">{{ $warning }}</div>
                                    @endforeach
                                    @if(! $row['is_test_candidate'] && empty($row['warnings']))
                                        <span class="text-[11px] text-emerald-700 font-bold">✓ 問題なし</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    <select name="rows[{{ $row['row_index'] }}][vendor_id]" class="w-44 px-2 py-1 bg-white border border-slate-300 rounded text-[11px]">
                                        <option value="">新規出店者を作成</option>
                                        @foreach($vendors as $v)
                                            <option value="{{ $v->id }}" {{ (int) ($row['matched_vendor_id'] ?? 0) === (int) $v->id ? 'selected' : '' }}>
                                                {{ $v->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2.5">
                                    <select name="rows[{{ $row['row_index'] }}][action]" class="goza-csv-action-select px-2 py-1 bg-white border border-slate-300 rounded text-[11px] font-bold">
                                        <option value="import" {{ $row['default_action'] === 'import' ? 'selected' : '' }}>通常取込</option>
                                        <option value="test_excluded" {{ $row['default_action'] === 'test_excluded' ? 'selected' : '' }}>テスト除外</option>
                                        <option value="skip" {{ $row['default_action'] === 'skip' ? 'selected' : '' }}>スキップ</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>
    @endif

</div>

@vite(['resources/js/goza-csv-import.js'])
</x-layouts.app>
