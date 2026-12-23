<!-- ========================================== -->
<!-- 第7章: 現場モバイル・マイシフト＆班長コンソール -->
<!-- ========================================== -->
<section id="sec-myshift" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div>
        <div class="flex items-center space-x-2 text-emerald-600 font-bold text-xs uppercase tracking-wider mb-1">
            <span>Chapter 07</span>
            <span>•</span>
            <span>Field Mobile Shift &amp; Leader Console</span>
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">第7章 現場モバイル・マイシフト運行＆👑班長コンソール</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
            現場スタッフ・ボランティアおよび👑班長が、名札のQRコードをスマホで読み取るだけでログイン不要で開ける専用画面です。受付状況の確認・業務タイムライン確認・班長専用の点呼表取得と本部要請を行えます。
        </p>
    </div>

    <!-- スマホ実画面と操作手順 -->
    <div class="flex flex-col md:flex-row items-center md:items-start gap-8">
        @include('manual.partials._screenshot', [
            'image' => '11_myshift_mobile.png',
            'alt' => '現場マイシフト実画面キャプチャ（スマホ表示）',
            'caption' => '現場マイシフト画面（スマホ表示）',
            'windowTitle' => 'スマホ表示 (390px相当) / タップで拡大',
            'variant' => 'mobile',
        ])

        <div class="space-y-3 text-xs sm:text-sm text-slate-700 flex-1 w-full">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <h3 class="font-bold text-slate-900 flex items-center space-x-2 text-sm">
                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shrink-0">1</span>
                    <span>名札QRで起動（運行日切替＆カレンダー保存）</span>
                </h3>
                <p class="text-slate-600 text-xs leading-relaxed">
                    スマホの標準カメラで名札QRコードを読み取ると専用ページが開きます。複数日程に参加する場合は上部スイッチャーで運行日（「すべて」含む）を切替でき、「📅 カレンダー保存 (.ics)」でスマホのカレンダーアプリに登録できます。
                </p>
            </div>

            <div class="p-3.5 bg-emerald-50/80 border border-emerald-200 rounded-xl space-y-1">
                <h3 class="font-bold text-emerald-950 flex items-center space-x-2 text-sm">
                    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shrink-0">2</span>
                    <span>本部受付ステータス＆所属班・集合場所の確認</span>
                </h3>
                <p class="text-emerald-900 text-xs leading-relaxed">
                    画面上部に「本日の受付状況（受付済・時刻等）」と所属班・班長名・集合場所が表示されます。<strong>受付登録そのものは本部テントのスタッフが行います</strong>（人員配置「当日受付・飛び込み」タブと自動連動）。未受付時は「当日は必ず本部受付をお済ませください」と案内が表示されます。
                </p>
            </div>

            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <h3 class="font-bold text-slate-900 flex items-center space-x-2 text-sm">
                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shrink-0">3</span>
                    <span>「NOW 進行中／NEXT 次の予定」タイムライン確認</span>
                </h3>
                <p class="text-slate-600 text-xs leading-relaxed">
                    所属班の業務が時系列で並び、現在時間帯と次の予定が強調表示されます。詳細アコーディオンを開くと作業内容や同じ班のメンバーを確認でき、担当班フィルターでの絞り込みや本部からの応援派遣バナー通知にも対応しています。
                </p>
            </div>

            <div class="p-3.5 bg-amber-50/80 border border-amber-200 rounded-xl space-y-1">
                <h3 class="font-bold text-amber-950 flex items-center space-x-2 text-sm">
                    <span class="w-5 h-5 rounded-full bg-amber-600 text-white flex items-center justify-center font-bold text-xs shrink-0">4</span>
                    <span>👑 班長コンソール（点呼表PDF・応援＆機材要請）</span>
                </h3>
                <p class="text-amber-900 text-xs leading-relaxed">
                    班長権限があるスタッフには「👑 班長コンソール」タブが表示されます。複数班担当時の切替、自班メンバー＆受入中の応援確認、<strong>自班（管轄子班含む）の点呼表PDFダウンロード</strong>、運行日当日の<strong>人員応援要請・必要機材申請</strong>とステータス確認を行えます。送信内容は本部ヘッダーの🔔通知ベルへ届きます。
                </p>
            </div>

            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <h3 class="font-bold text-slate-900 flex items-center space-x-2 text-sm">
                    <span class="w-5 h-5 rounded-full bg-slate-700 text-white flex items-center justify-center font-bold text-xs shrink-0">5</span>
                    <span>閲覧専用モード（運行日前）について</span>
                </h3>
                <p class="text-slate-600 text-xs leading-relaxed">
                    運行日当日までは「👀 運行前・閲覧専用」バッジが表示され、シフト・集合場所・予定タスクの事前確認に専念できます。班長による本部への人員応援・機材申請は運行日当日から有効になります。
                </p>
            </div>
        </div>
    </div>

    <!-- 安全心得 & 保存案内 -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="p-4 bg-amber-50/80 border border-amber-200 rounded-xl space-y-2">
            <div class="font-bold text-amber-950 flex items-center space-x-1.5 text-sm">
                <span>☀️</span>
                <span>ボランティア現場心得 &amp; 熱中症予防ルール</span>
            </div>
            <ul class="list-disc list-inside text-amber-900 space-y-1 leading-relaxed text-[11px]">
                <li><strong>こまめな水分・塩分補給:</strong> 喉が渇く前に給水所・本部テントで補給してください。</li>
                <li><strong>無理のない体調申告:</strong> 少しでも異変を感じたら我慢せず班長・本部へ連絡してください。</li>
                <li><strong>笑顔での挨拶・安全誘導:</strong> 来場者・近隣店舗への丁寧な声かけで安全な運行を守ります。</li>
                <li><strong>直射日光の回避:</strong> 待機時は日陰・テント下を利用し、帽子やタオルを活用しましょう。</li>
            </ul>
        </div>
        <div class="p-4 bg-indigo-50/80 border border-indigo-200 rounded-xl space-y-2">
            <div class="font-bold text-indigo-950 flex items-center space-x-1.5 text-sm">
                <span>📲</span>
                <span>マイシフトURLの保存・名札紛失時</span>
            </div>
            <ul class="list-disc list-inside text-indigo-950 space-y-1 leading-relaxed text-[11px]">
                <li><strong>URLコピー:</strong> 画面最下部の「このページのURLをコピーして保存」でメモやLINE Keepに控えられます。</li>
                <li><strong>ホーム画面に追加:</strong> スマホブラウザの共有メニューから追加するとアプリ感覚で起動できます。</li>
                <li><strong>名札を紛失した場合:</strong> 本部で旧QRを即時無効化（トークン再発行）し、新しい名札を単一印刷します。</li>
            </ul>
        </div>
    </div>
</section>
