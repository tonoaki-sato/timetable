<!-- ========================================== -->
<!-- 付録: FAQ & トラブルシューティング -->
<!-- ========================================== -->
<section id="sec-faq" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center space-x-2 text-indigo-600 font-bold text-xs uppercase tracking-wider mb-1">
                <span>Appendix</span>
                <span>•</span>
                <span>Troubleshooting &amp; FAQ</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">付録 よくある質問（FAQ）＆トラブル対応</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1.5 leading-relaxed">
                準備期間・まつり当日・事後精算でよく発生する疑問と対処法をまとめました。キーワード検索に一致した質問は自動で開きます。
            </p>
        </div>
        <button type="button"
            data-action="toggle-accordions"
            data-target="#manual-faq-accordions"
            data-state="closed"
            class="inline-flex items-center space-x-1 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-xl text-xs font-bold transition shadow-2xs cursor-pointer shrink-0 print:hidden">
            <span data-icon>🔽</span>
            <span data-label>すべて開く</span>
        </button>
    </div>

    <div id="manual-faq-accordions" data-searchable-accordions class="space-y-3">
        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>雨天順延や時刻変更が発生した場合、どこを変更すればよいですか？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                「運行日程管理（/timetables）」で対象日の時間帯・道路規制枠を更新し、個別作業は「タスク管理（/tasks）」で日時を編集してください。変更は当日進行表マトリクスおよび現場マイシフト（リアルタイム同期）へ反映されます。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>急な欠席が出た場合、スタッフを交代・応援手配するには？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                「人員配置（/assignments）」の「当日受付・飛び込み」タブで欠席記録を行い、「空き時間・応援派遣」タブから本部待機または他班の流動可メンバーを一時応援派遣してください。任務完了後は「帰任」ボタンで元の班へ戻します。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>当日飛び込みでボランティア参加してくれた人はどうやって登録しますか？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                「人員配置（/assignments）」の「当日受付・飛び込み」タブにある飛び込み登録フォームを使用します。スタッフ作成・指定班への配置・当日受付済処理が1操作で完了し、その場でマイシフトQRコードを表示できます。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>印刷したときに色分けバッジが白く抜ける・ボタンが映り込む場合は？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                本システムはPrint CSSにより印刷時はサイドバー・検索バー・操作ボタンを自動非表示にします。色分けバッジや帯バーを綺麗に印刷するには、ブラウザ印刷ダイアログ詳細設定で<strong>「背景のグラフィック」を有効</strong>にしてください。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>閲覧者（viewer）アカウントで一部のPDFや確定版が表示・ダウンロードできません。</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                個人情報保護のため、閲覧者ロールでは「🔐 個人情報制御」対象のござ市関連帳票（申込一覧・出店一覧・保健所提出・受付集金・備品引渡）およびそれらを含む確定スナップショットへのアクセスが制限されています。業務上必要な場合は管理者へ権限変更をご相談ください。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>帳票センターの「確定版スナップショット」を誤って削除することはありますか？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                管理者が「🔒 ロック保護」を設定したスナップショットは削除できなくなります。総会・保健所提出・最終精算など残すべき確定版は、保存後に必ずロック保護を設定することを推奨します。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>ござ市の料金単価を改定したら、過去の開催回次の金額まで変わってしまいますか？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                いいえ。過去の確定申込および当日追加販売データには登録当時の単価がスナップショットとして保存されているため、現行単価を改定しても過去実績の金額は保護されます。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>ござ市で当日に追加ゴミ袋を現金販売した分はどこへ反映しますか？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                当日は「④ 追加ゴミ袋販売・現金受領チェックシート」に記帳し、日計を「① 当日受付・現金集金チェックシート」末尾のレジ突合表へ転記します。イベント終了後、「当日受付・集金（/goza/checkin）」で当日追加販売数を入力すると「事後精算」の現金総収入へ自動合算されます。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>カラーコーン配置図の数量を資機材必要数へ反映させる方法は？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                「年次 資機材必要数・在庫管理（/equipments/requirements）」を開き、「自動算定反映」ボタンを実行してください。ござ市貸出品・ブース設備・カラーコーン配置図の集計結果が必要数量へ反映され、在庫過不足を確認できます。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>白地図を編集した後、来場者マップへ変更を取り込めますか？</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                来場者マップエディタ上部の「🔄 会場配置・白地図と同期」をクリックすると、差分プレビューが表示され、必要な項目だけを確認しながら安全に同期適用できます。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>スタッフがQR付き名札を紛失しました。第三者にシフトを見られないか心配です。</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                「スタッフ名簿（/staff）」で該当スタッフの「トークン再発行」を実行してください。紛失した旧QRコード／URLは即座に404で無効化され、新しいQRコード付き名札を単一印刷で再発行できます。
            </p>
        </details>

        <details class="group p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm transition">
            <summary class="font-bold text-slate-900 flex items-center justify-between list-none cursor-pointer">
                <span class="flex items-center space-x-2">
                    <span class="text-indigo-600 font-bold">Q.</span>
                    <span>マイシフトに「運行前・閲覧専用」と出て、班長要請ボタンが押せません。</span>
                </span>
                <span class="text-slate-400 group-open:rotate-180 transition-transform shrink-0">▼</span>
            </summary>
            <p class="mt-3 text-slate-600 leading-relaxed text-xs border-t border-slate-200 pt-3">
                安全運用上、運行日当日より前は事前確認のための閲覧専用モードとなっています。該当する運行日の当日になると「班長コンソール」内の人員応援要請・必要機材申請フォームが自動的に有効になります。
            </p>
        </details>
    </div>
</section>
