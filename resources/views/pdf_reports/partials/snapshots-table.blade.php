<!-- 履歴用フィルターバー -->
<div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs">
    <form method="GET" action="{{ route('pdf-reports.index') }}" class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="festival_edition_id" value="{{ $center->edition->id }}">
            <input type="hidden" name="tab" value="snapshots">
            <input type="hidden" name="staff_scope" value="{{ $center->staffScope }}">
            @if($center->targetDate)
                <input type="hidden" name="target_date" value="{{ $center->targetDate }}">
            @endif

            <select name="snapshot_category" data-auto-submit aria-label="カテゴリ絞り込み"
                class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800">
                <option value="">すべてのカテゴリ</option>
                @foreach(App\Enums\PdfReportCategory::cases() as $cat)
                    <option value="{{ $cat->value }}" {{ request('snapshot_category') === $cat->value ? 'selected' : '' }}>
                        {{ $cat->icon() }} {{ $cat->label() }}
                    </option>
                @endforeach
            </select>

            @if($center->batches->isNotEmpty())
                <select name="batch_key" data-auto-submit aria-label="一括保存パック絞り込み"
                    class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 max-w-xs">
                    <option value="">すべての一括保存パック</option>
                    @foreach($center->batches as $batch)
                        <option value="{{ $batch['batch_key'] }}" {{ request('batch_key') === $batch['batch_key'] ? 'selected' : '' }}>
                            📦 {{ $batch['version_label'] }}（{{ $batch['count'] }}件 / {{ $batch['created_at_label'] }}）
                        </option>
                    @endforeach
                </select>
            @endif

            <input type="text" name="snapshot_search" value="{{ request('snapshot_search') }}"
                placeholder="版名・帳票名・メモで検索..."
                aria-label="履歴検索"
                class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-800 w-52">

            <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition cursor-pointer">
                絞り込み
            </button>

            @if(request()->filled('snapshot_category') || request()->filled('batch_key') || request()->filled('snapshot_search'))
                <a href="{{ route('pdf-reports.index', ['festival_edition_id' => $center->edition->id, 'tab' => 'snapshots']) }}"
                    class="px-2.5 py-1.5 bg-white border border-slate-300 text-slate-600 hover:bg-slate-100 rounded-lg font-bold transition">
                    解除
                </a>
            @endif
        </div>

        <span class="text-xs text-slate-500 font-mono shrink-0">
            表示中 <strong class="text-slate-800">{{ $center->snapshots->count() }}</strong> 件
        </span>
    </form>
</div>

<!-- 確定スナップショット履歴テーブル -->
<div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                <tr>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap">保存日時 / 版名</th>
                    <th scope="col" class="px-3 py-2.5">帳票名 / 対象・メモ</th>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap">状態・属性</th>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap">サイズ / ハッシュ</th>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap">作成者</th>
                    <th scope="col" class="px-3 py-2.5 whitespace-nowrap text-right w-60">操作</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($center->snapshots as $snapshot)
                    @php
                        $presenter = $snapshot->presenter();
                        $canDownload = ! $snapshot->contains_sensitive || $center->canViewSensitive;
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition" data-snapshot-id="{{ $snapshot->id }}">
                        <td class="px-3 py-2.5 whitespace-nowrap">
                            <div class="font-bold text-slate-800">{{ $snapshot->version_label }}</div>
                            <div class="text-[10px] text-slate-500 font-mono mt-0.5">{{ $presenter->createdAtLabel() }}</div>
                        </td>

                        <td class="px-3 py-2.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full border text-[10px] font-bold {{ $presenter->categoryBadgeClasses() }}">
                                    {{ $presenter->categoryIcon() }} {{ $presenter->categoryLabel() }}
                                </span>
                                <span class="font-bold text-slate-800">{{ $presenter->displayTitle() }}</span>
                                @if($snapshot->batch_key)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold">一括保存</span>
                                @endif
                            </div>
                            @php $optSummary = $presenter->optionsSummary(); @endphp
                            @if($optSummary !== '' || $snapshot->notes)
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    @if($optSummary !== '')
                                        <span class="font-mono mr-2">[{{ $optSummary }}]</span>
                                    @endif
                                    @if($snapshot->notes)
                                        <span>{{ $snapshot->notes }}</span>
                                    @endif
                                </div>
                            @endif
                        </td>

                        <td class="px-3 py-2.5 whitespace-nowrap">
                            <div class="flex flex-col items-start gap-1">
                                @if($snapshot->is_locked)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">🔒 確定ロック</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold">編集可</span>
                                @endif
                                @if($snapshot->contains_sensitive)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">⚠️ 機微情報含む</span>
                                @endif
                            </div>
                        </td>

                        <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px]">
                            <div class="text-slate-700 font-bold">{{ $presenter->formattedFileSize() }}</div>
                            <div class="text-slate-400" title="SHA-256: {{ $snapshot->sha256_hash }}">{{ $presenter->shortHash() }}…</div>
                        </td>

                        <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">
                            {{ $snapshot->creator?->name ?? '不明' }}
                        </td>

                        <td class="px-3 py-2.5 whitespace-nowrap text-right">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                @if($canDownload)
                                    <a href="{{ route('pdf-reports.snapshots.download', $snapshot) }}"
                                        class="inline-flex items-center space-x-1 px-2.5 py-1 bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 hover:border-indigo-600 rounded-lg text-xs font-bold transition">
                                        <span>⬇️</span><span>DL</span>
                                    </a>
                                    <a href="{{ route('pdf-reports.snapshots.download', ['snapshot' => $snapshot->id, 'inline' => 1]) }}"
                                        target="_blank" rel="noopener"
                                        class="inline-flex items-center px-2 py-1 bg-white hover:bg-slate-100 text-slate-600 border border-slate-300 rounded-lg text-xs font-bold transition"
                                        title="ブラウザでPDFを開く">
                                        👁️
                                    </a>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 bg-slate-100 text-slate-400 border border-slate-200 rounded-lg text-[11px] font-bold"
                                        title="個人情報を含むため閲覧者アカウントではダウンロードできません">
                                        🔒 権限外
                                    </span>
                                @endif

                                @if($center->canCreateSnapshot)
                                    <button type="button"
                                        class="btn-open-edit-snapshot inline-flex items-center space-x-1 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                        data-edit-payload="{{ json_encode($presenter->toEditPayload(), JSON_UNESCAPED_UNICODE) }}">
                                        <span>✏️</span><span>編集</span>
                                    </button>
                                @endif

                                @if($center->canDeleteSnapshot && ! $snapshot->is_locked)
                                    <form action="{{ route('pdf-reports.snapshots.destroy', $snapshot) }}" method="POST"
                                        data-confirm="スナップショット「{{ $snapshot->version_label }}」と保存済みPDFを削除しますか？この操作は取り消せません。">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer">
                                            <span>🗑️</span><span>削除</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                            この開催回次の確定スナップショットはまだ保存されていません。「最新PDF出力」タブから保存してください。
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
