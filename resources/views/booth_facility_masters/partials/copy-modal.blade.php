<!-- 別開催回次コピー モーダル -->
<div id="copyMastersModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="copyModalTitle">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-xl space-y-4 border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
            <h3 id="copyModalTitle" class="text-base font-bold text-slate-900 flex items-center space-x-1.5">
                <span>📋</span>
                <span>別開催回次からマスターを複製</span>
            </h3>
            <button type="button" id="copyModalCloseBtn" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">✕</button>
        </div>
        <form method="POST" action="{{ route('booth-facility-masters.copy-from') }}" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="target_festival_edition_id" value="{{ $edition->id }}">
            @foreach($returnQuery ?? [] as $rk => $rv)
                <input type="hidden" name="return_query[{{ $rk }}]" value="{{ $rv }}">
            @endforeach
            <div>
                <label for="copySourceEdition" class="block font-bold text-slate-700 mb-1">複製元の開催回次（例: 昨年度）</label>
                <select id="copySourceEdition" name="source_festival_edition_id" required class="w-full bg-slate-50 border border-slate-300 rounded-lg py-1.5 px-2.5 text-slate-800">
                    @foreach($otherEditions as $other)
                        <option value="{{ $other->id }}">
                            {{ $other->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-start space-x-2 text-slate-700 cursor-pointer p-2.5 bg-indigo-50/50 rounded-lg border border-indigo-200">
                <input type="checkbox" name="copy_map_placements" value="1" checked class="mt-0.5 rounded border-slate-300 text-indigo-600">
                <span>
                    <span class="font-bold block">🗺️ 会場図面上の配置座標も一緒に複製する（推奨）</span>
                    <span class="text-[11px] text-slate-500">複製元の会場図面レイアウト（図面コード・座標・角度・形状）を複製先回次の同じ白地図図面へ自動紐づけして引き継ぎます。</span>
                </span>
            </label>
            <label class="flex items-start space-x-2 text-slate-700 cursor-pointer p-2.5 bg-slate-50 rounded-lg border border-slate-200">
                <input type="checkbox" name="overwrite" value="1" class="mt-0.5 rounded border-slate-300 text-indigo-600">
                <span>
                    <span class="font-bold block">既存のマスターを削除して完全に上書きする</span>
                    <span class="text-[11px] text-slate-500">未チェック時は、複製先に未登録のマスター（エリア・区分・名称・出店者が一致しないもの）のみ追加複製します。</span>
                </span>
            </label>
            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-200">
                <button type="button" id="copyModalCancelBtn" class="px-3.5 py-1.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-bold transition cursor-pointer">
                    キャンセル
                </button>
                <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold shadow-2xs transition cursor-pointer">
                    📋 選択した回次から複製する
                </button>
            </div>
        </form>
    </div>
</div>
