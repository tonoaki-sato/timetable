<x-layouts.app title="幹事会向けプレゼンテーション資料">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

        <!-- ページヘッダー & ツールバー -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <div class="flex items-center space-x-2.5">
                    <span class="text-3xl">📽️</span>
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="bg-indigo-100 text-indigo-800 text-[10px] font-extrabold px-2 py-0.5 rounded-full">幹事会専用</span>
                            <span class="text-xs text-slate-500">令和9年度（2027年・第35回）運行見える化と資料整備のご協力提案</span>
                        </div>
                        <h1 class="text-2xl font-black text-slate-900 tracking-tight mt-0.5">まつり実行委員会 幹事会向けプレゼンテーション</h1>
                    </div>
                </div>
            </div>

            <!-- コントロールボタン群 -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- スライド切替セレクト -->
                <div class="relative">
                    <select id="slideSelect"
                        class="bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700 py-1.5 pl-3 pr-8 focus:ring-2 focus:ring-indigo-500 shadow-xs cursor-pointer">
                        <!-- JSで動的生成 -->
                    </select>
                </div>

                <!-- 発表者ノート表示切替ボタン -->
                <button type="button" id="toggleNotesBtn"
                    class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 rounded-lg text-xs font-bold transition flex items-center space-x-1.5 shadow-xs cursor-pointer"
                    title="発表者用トークスクリプトの表示・非表示を切替 (ショートカット: N)">
                    <span>🎙️</span>
                    <span id="notesBtnText">原稿ノート: ON</span>
                </button>

                <!-- 全画面プロジェクターモードボタン -->
                <button type="button" id="toggleFullscreenBtn"
                    class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition flex items-center space-x-1.5 shadow-xs cursor-pointer"
                    title="プロジェクター・全画面モードで投影 (ショートカット: F)">
                    <span>🖥️</span>
                    <span>全画面投影</span>
                </button>

                <!-- 印刷 / PDF出力ボタン -->
                <button type="button" id="printPresentationBtn"
                    class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-xs font-bold transition flex items-center space-x-1.5 shadow-xs cursor-pointer print:hidden">
                    <span>🖨️</span>
                    <span>全スライド印刷 / PDF</span>
                </button>
            </div>
        </div>

        <!-- プレゼンテーション本体コンテナ -->
        <div id="presentationContainer" class="relative bg-slate-900 text-white rounded-3xl p-4 sm:p-8 shadow-2xl border border-slate-800 min-h-[580px] flex flex-col justify-between overflow-hidden">

            <!-- スライド上部ナビゲーション / プログレスバー -->
            <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-6">
                <div class="flex items-center space-x-3">
                    <span class="text-xs font-mono font-bold px-2 py-0.5 rounded bg-indigo-950 text-indigo-300 border border-indigo-700/60" id="slideBadge">
                        SLIDE 01 / 18
                    </span>
                    <span class="text-xs text-slate-400 font-medium truncate max-w-[200px] sm:max-w-md" id="slideSectionName">
                        表紙
                    </span>
                </div>
                <div class="flex items-center space-x-1.5 text-xs text-slate-400">
                    <span class="hidden sm:inline text-[11px] text-slate-500 mr-2">左右キー [← / →] または Space で進行</span>
                    <button type="button"
                        class="p-1.5 sm:px-3 sm:py-1 bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-200 transition font-bold disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer" id="prevBtn">
                        ◀ 前へ
                    </button>
                    <button type="button"
                        class="p-1.5 sm:px-3 sm:py-1 bg-indigo-600 hover:bg-indigo-500 rounded-lg text-white transition font-bold disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer" id="nextBtn">
                        次へ ▶
                    </button>
                    <!-- 全画面表示解除ボタン -->
                    <button type="button" id="exitFullscreenBtn"
                        class="hidden items-center space-x-1 p-1.5 sm:px-3 sm:py-1 bg-red-900/70 hover:bg-red-800 text-red-100 border border-red-500/60 rounded-lg transition font-bold cursor-pointer shadow-sm ml-2"
                        title="全画面表示を解除する (Escキーでも解除可能)">
                        <span>✕</span>
                        <span>全画面解除 (Esc)</span>
                    </button>
                </div>
            </div>

            <!-- プログレスバー -->
            <div class="w-full bg-slate-800 h-1.5 rounded-full overflow-hidden mb-6">
                <div id="progressBar" class="bg-indigo-500 h-full transition-all duration-300 ease-out w-0"></div>
            </div>

            <!-- ========================================================= -->
            <!-- 各スライド定義エリア (JSで1枚ずつ active にする) -->
            <!-- ========================================================= -->
            <div class="flex-1 flex flex-col justify-center">

                <!-- スライド 01: 表紙 -->
                <div class="slide-content" data-title="表紙: 幹事会向けご提案" data-section="導入">
                    <div class="text-center py-8 sm:py-12 max-w-4xl mx-auto">
                        <div class="inline-flex items-center space-x-2 bg-indigo-500/20 border border-indigo-500/40 px-3 py-1 rounded-full text-indigo-300 text-xs font-bold mb-4">
                            <span>🏮</span>
                            <span>令和9年度（2027年・第35回）保土ケ谷宿場まつり 実行委員会 幹事会資料</span>
                        </div>
                        <h2 class="text-2xl sm:text-4xl lg:text-5xl font-black text-white tracking-tight leading-tight">
                            まつり運行の<span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 via-sky-300 to-indigo-300">「見える化」</span>で<br>
                            より適切な指示と安心の運営を実現するために
                        </h2>
                        <p class="text-sm sm:text-lg text-slate-300 mt-6 leading-relaxed max-w-2xl mx-auto">
                            〜システム操作のお願いではなく、<br class="hidden sm:inline">運行の見える化と配布資料の整備にご協力をお願いします〜
                        </p>
                        <div class="mt-8 pt-6 border-t border-slate-800/80 flex flex-wrap items-center justify-center gap-4 text-xs text-slate-400">
                            <div>発表：まつり実行委員会 運営本部（佐藤）</div>
                            <div>•</div>
                            <div>本番日程：2027年10月10日〜11日</div>
                            <div>•</div>
                            <div>想定時間：約12〜15分</div>
                        </div>
                    </div>
                </div>

                <!-- スライド 02: 本日の目的と3つのお約束 -->
                <div class="slide-content hidden" data-title="本日の目的と3つのお約束" data-section="第1部: 課題と趣旨">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">Purpose &amp; Promises</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">本日の目的と、最初にお伝えする3つのお約束</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">本業の合間でご協力いただく皆様に、新しい操作負担は求めません</p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                            <div class="bg-emerald-950/40 border border-emerald-500/40 p-5 rounded-2xl">
                                <div class="text-2xl mb-2">📄</div>
                                <div class="text-xs font-bold text-emerald-300 mb-1">お約束 ①</div>
                                <h3 class="font-bold text-base text-white">ログインや操作の強制なし</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    今まで通り<strong class="text-white">紙とPDFの受け取りだけ</strong>で100%参加できます。操作説明会もありません。
                                </p>
                            </div>
                            <div class="bg-indigo-950/40 border border-indigo-500/40 p-5 rounded-2xl">
                                <div class="text-2xl mb-2">🤝</div>
                                <div class="text-xs font-bold text-indigo-300 mb-1">お約束 ②</div>
                                <h3 class="font-bold text-base text-white">入力は私が代行</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    新しいツールへの入力作業は不要です。メモや既存資料をもとに<strong class="text-white">登録は私（佐藤）が代行</strong>します。
                                </p>
                            </div>
                            <div class="bg-sky-950/40 border border-sky-500/40 p-5 rounded-2xl">
                                <div class="text-2xl mb-2">📅</div>
                                <div class="text-xs font-bold text-sky-300 mb-1">お約束 ③</div>
                                <h3 class="font-bold text-base text-white">4年かけて無理なく段階導入</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    今年（第35回）はまず<strong class="text-white">「資料が見やすくて直しが速い」</strong>ところから。急いで切り替えません。
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 bg-slate-800/70 border border-slate-700 p-4 rounded-2xl text-xs sm:text-sm text-slate-300">
                            <span class="font-bold text-indigo-300">🎯 本日のお話：</span>
                            ①当日の私の混乱状況の共有 → ②情報集約で楽になること → ③教えていただきたい3つの情報
                        </div>
                    </div>
                </div>

                <!-- スライド 03: 当日の私の混乱状況 -->
                <div class="slide-content hidden" data-title="当日の私の混乱状況（4つの実態）" data-section="第1部: 課題と趣旨">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-red-400 font-bold uppercase tracking-wider mb-1">Actual Situation</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">当日の私の混乱状況：現場で直面した4つの負荷</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">本陣受付裏への来客集中と備品対応に追われ、運行指示が常に綱渡りでした</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
                            <div class="bg-slate-800/80 border border-slate-700 p-4 sm:p-5 rounded-2xl">
                                <div class="flex items-center space-x-2 text-indigo-300 font-bold text-sm mb-1">
                                    <span>👥</span>
                                    <span>① 本陣受付裏の立地による来客・応対の集中</span>
                                </div>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    待機場所が本陣受付のすぐ後ろで仕切りがなく、一般来場者・ござ市出店者・ボランティア・実行委員などあらゆる人が直接アクセス可能。常に問い合わせ、挨拶、世間話の応対に追われ、統括業務に集中できない環境だった。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 sm:p-5 rounded-2xl">
                                <div class="flex items-center space-x-2 text-indigo-300 font-bold text-sm mb-1">
                                    <span>⏱️</span>
                                    <span>② 紙テーブルとスマホ時計での綱渡りな運行把握</span>
                                </div>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    ひっきりなしの対面応対の合間に、紙の運行管理テーブルとスマホ時計を常に見比べ、運行全体の把握に神経を尖らせていた。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 sm:p-5 rounded-2xl">
                                <div class="flex items-center space-x-2 text-indigo-300 font-bold text-sm mb-1">
                                    <span>🚦</span>
                                    <span>③ 通りの状況変化に伴う急な人員確保と指示出し</span>
                                </div>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    通行止め開始・解除前後、ござ市開始・終了前後など、通りの状況変化を見越して「誰が動けるか」直前で人員確保と指示出しに奔走していた。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 sm:p-5 rounded-2xl">
                                <div class="flex items-center space-x-2 text-indigo-300 font-bold text-sm mb-1">
                                    <span>📦</span>
                                    <span>④ 多種多様な備品の持ち出し対応と問い合わせ殺到</span>
                                </div>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    台車の勝手な持ち出し防止（一例）に加え、カラーコーンや交通整理用の棒の持ち出し、ニッパー・ガムテープ等消耗品の問い合わせが本陣受付裏に次々と寄せられ、日別の搬入出手順の確認にも追われていた。
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 04: なぜ混乱したのか？（構造的ボトルネック） -->
                <div class="slide-content hidden" data-title="なぜ混乱したのか？（構造的ボトルネック）" data-section="第1部: 課題と趣旨">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-red-400 font-bold uppercase tracking-wider mb-1">Root Causes</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">なぜ混乱したのか？ 受付裏の環境と、全体共有の仕組み不足</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">各部会の綿密な計画が全体に一覧化されておらず、本陣受付裏への対応集中も重なり指示が後手に回った</p>

                        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-700 bg-slate-800/60 text-xs sm:text-sm">
                            <table class="w-full text-left">
                                <thead class="bg-slate-800 text-slate-300 font-bold border-b border-slate-700">
                                    <tr>
                                        <th class="p-3.5 w-1/3">直面していた要因</th>
                                        <th class="p-3.5">生じていた指示出しのボトルネック</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-700/60 text-slate-300">
                                    <tr>
                                        <td class="p-3.5 font-bold text-indigo-300">待機場所（本陣受付裏）のオープン性</td>
                                        <td class="p-3.5">仕切りがなく誰でも直接声をかけられるため、<strong class="text-red-400">対面応対や挨拶が途切れず、運行指示に専念できない</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="p-3.5 font-bold text-indigo-300">紙テーブルと時計を見比べる運用</td>
                                        <td class="p-3.5">応対の合間では、<strong class="text-red-400">リアルタイムの進行状況の全体把握が追いつかない</strong></td>
                                    </tr>
                                    <tr>
                                        <td class="p-3.5 font-bold text-indigo-300">通行止め・ござ市の節目対応</td>
                                        <td class="p-3.5">誰がどこで動けるかが一覧化されておらず、<strong class="text-red-400">直前になって慌てて人員を確保・指示出し</strong>する</td>
                                    </tr>
                                    <tr>
                                        <td class="p-3.5 font-bold text-indigo-300">台車・備品の管理と日別搬入出<br><span class="text-[11px] font-normal text-slate-400">（※台車の管理は一例）</span></td>
                                        <td class="p-3.5">カラーコーン、交通整理用の棒、ニッパー・ガムテープ等の場所や日別搬入出が一覧共有されておらず、<strong class="text-red-400">本陣受付裏へ問い合わせが集中し確認に追われる</strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- スライド 05: 目指す姿 -->
                <div class="slide-content hidden" data-title="目指す姿: 紙×見える化のハイブリッド運営" data-section="第1部: 課題と趣旨">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-emerald-400 font-bold uppercase tracking-wider mb-1">Vision</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">目指すのは「状況把握に追われる運営」から<br>無理なく続ける「紙×見える化」ハイブリッド運営へ</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">慣れた紙の配布物を主軸に残しつつ、情報を1か所に集約して把握と指示にゆとりを生みます</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                            <div class="bg-red-950/30 border border-red-500/40 p-5 rounded-2xl">
                                <div class="flex items-center space-x-2 text-red-400 font-bold text-sm mb-2">
                                    <span>❌</span>
                                    <span>これまで（状況把握と確認に忙殺）</span>
                                </div>
                                <p class="text-xs text-red-200 mb-3 leading-relaxed">
                                    受付裏で対面応対・備品対応に追われながら紙と時計を見比べ、資料修正のたびに複数ファイルを直し、搬入出の確認に奔走
                                </p>
                                <div class="bg-red-900/40 p-3 rounded-xl border border-red-700/50 text-center font-bold text-red-300 text-xs sm:text-sm">
                                    「確認と資料直しに追われ、指示が後手に回る」
                                </div>
                            </div>

                            <div class="bg-emerald-950/30 border border-emerald-500/40 p-5 rounded-2xl">
                                <div class="flex items-center space-x-2 text-emerald-400 font-bold text-sm mb-2">
                                    <span>⭕</span>
                                    <span>これから（紙×見える化のハイブリッド）</span>
                                </div>
                                <p class="text-xs text-emerald-200 mb-3 leading-relaxed">
                                    情報を1か所に集約し、本部は画面で全体把握・現場や幹事会へは見やすい最新PDF・印刷物をすぐ配布
                                </p>
                                <div class="bg-emerald-900/40 p-3 rounded-xl border border-emerald-700/50 text-center font-bold text-emerald-300 text-xs sm:text-sm">
                                    「全体が見えて資料も揃うから、余裕を持って動ける」
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 06: 変化① 一瞥把握と先手指示 -->
                <div class="slide-content hidden" data-title="変化①: 一瞥把握と通りの変化への先手指示" data-section="第2部: 4つの実利">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">Benefit 01</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">運行状況の把握が一瞬になり、通りの変化に先手で指示が出せる</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">対面応対の合間でも現在地が一目で分かり、直前に慌てて人を集めずに済みます</p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                            <div class="bg-slate-800/80 border border-slate-700 p-5 rounded-2xl">
                                <span class="text-2xl">👀</span>
                                <h3 class="font-bold text-sm text-indigo-300 mt-2">一瞥で現在地が分かる</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    紙をめくり時計と見比べる手間を削減。本部画面や整理された進行表PDFで「今どの班が動く時間か」がすぐ判明。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-5 rounded-2xl">
                                <span class="text-2xl">🚦</span>
                                <h3 class="font-bold text-sm text-indigo-300 mt-2">15〜30分前に先手指示</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    通行止め開始・解除やござ市開始・終了など、通りが変わる節目に合わせて余裕を持って人員配置を確認・指示。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-5 rounded-2xl">
                                <span class="text-2xl">🎯</span>
                                <h3 class="font-bold text-sm text-indigo-300 mt-2">配布する紙の質も揃う</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    同じ情報から班別点呼表や配置一覧PDFもそのまま印刷でき、現場へ「誰が何をするか」を迷わず共有可能。
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 07: 変化② 台車・備品・搬入出・駐車場 -->
                <div class="slide-content hidden" data-title="変化②: 台車・備品管理と搬入出・駐車場整理" data-section="第2部: 4つの実利">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">Benefit 02</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">台車・各種備品の管理適正化と、日別搬入出・駐車場制約の整理</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">備品ルールや搬入出計画が一元化され、本陣受付裏への問い合わせ集中や確認負担を解消</p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                            <div class="bg-slate-800/80 border border-slate-700 p-4 sm:p-5 rounded-2xl">
                                <div class="text-2xl mb-1">🛒</div>
                                <h3 class="font-bold text-sm text-indigo-300">台車・コーン・誘導棒の管理</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    台車の勝手な持ち出し防止（一例）はもちろん、カラーコーンや交通整理用の棒の定位置・利用ルールを事前共有し混乱を防止。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 sm:p-5 rounded-2xl">
                                <div class="text-2xl mb-1">✂️</div>
                                <h3 class="font-bold text-sm text-indigo-300">ニッパー・テープ等消耗品の定位置化</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    「ニッパーどこ？」「ガムテープある？」等の保管場所を可視化。本陣受付裏への問い合わせ殺到を大幅に削減。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 sm:p-5 rounded-2xl">
                                <div class="text-2xl mb-1">📅</div>
                                <h3 class="font-bold text-sm text-indigo-300">1・2日目搬入出差＆駐車場遵守</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    日によって異なる搬入・搬出の場所や時間、貸切駐車場（3箇所）の利用時間を事前一元化。近隣トラブルや確認負担を防止。
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 08: 変化③ 各部会の資料づくり・転記・届出の手間軽減 -->
                <div class="slide-content hidden" data-title="変化③: 資料づくり・転記・届出の手間も軽減" data-section="第2部: 4つの実利">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-emerald-400 font-bold uppercase tracking-wider mb-1">Benefit 03</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">各部会の「資料づくり・転記・届出」の手間も減らせます</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">すでに全21種類のPDF帳票を出力できるため、事務負担の重い部会ほど実利を実感できます</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6 text-xs sm:text-sm">
                            <div class="bg-slate-800/80 border border-slate-700 p-4 rounded-2xl">
                                <div class="font-bold text-indigo-300 mb-1">🗂️ 運営・組織・スケジュール</div>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    年間スケジュール一覧、組織図、所属スタッフ一覧、2段組名簿、QR付き名札カード。会議後の変更もすぐ改訂版PDFでお届けします。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 rounded-2xl">
                                <div class="font-bold text-indigo-300 mb-1">📋 進行・人員配置・現場点呼</div>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    進行表マトリクス（A4横）、担当班体制一覧、班別人員配置・応援一覧、班別現場点呼表（1班1ページ）。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 rounded-2xl">
                                <div class="font-bold text-emerald-300 mb-1">🏪 ござ市・行政届出（負担大の領域）</div>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    申込一覧、出店・機材・料金一覧、出店許可証一括出力、保健所提出用明細、当日受付・備品貸出・巡回・ゴミ袋販売シート①〜④。
                                </p>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 rounded-2xl">
                                <div class="font-bold text-sky-300 mb-1">🗺️ 資機材・レンタル・各種図面</div>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    年次資機材必要数・在庫一覧、レンタル数量・料金内訳書、統合白地図ベクターPDF（A3可変）、来場者向けマップPDF。
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 09: 変化④ 来年（第36回）からはゼロから作り直し不要 -->
                <div class="slide-content hidden" data-title="変化④: 来年（第36回）からの引き継ぎ資産化" data-section="第2部: 4つの実利">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">Benefit 04</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">来年（第36回）からは「ゼロから作り直し」が不要になります</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">今年のデータがそのまま次年度の叩き台・委員会の資産として残ります</p>

                        <div class="bg-gradient-to-r from-indigo-950/60 to-slate-800 border border-indigo-700/60 p-6 rounded-2xl mt-6">
                            <div class="flex items-center space-x-3 text-indigo-300 font-bold text-base mb-2">
                                <span class="text-2xl">🔄</span>
                                <span>前年度実績を叩き台に、毎年の準備をショートカット</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                                今年まとめた<strong>「タイムテーブル」「担当班体制」「資機材必要数」「レンタル明細」「ブース設備」「来場者マップ」</strong>は、来年度へ引き継いで再利用できます。
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4 pt-4 border-t border-slate-700/60 text-xs text-slate-300">
                                <div>✅ 毎年ゼロから資料を探さない</div>
                                <div>✅ 「去年どうだった？」がすぐ分かる</div>
                                <div>✅ 担当交代でもノウハウが残る</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 10: 活用イメージ① 本部全体マトリクス -->
                <div class="slide-content hidden" data-title="活用イメージ①: 本部全体マトリクス" data-section="第3部: 実画面イメージ">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">UI Preview 01</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">いただいた情報は、まず本部全体マトリクスで見える化されます</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">時間軸 × 担当班で全体の進捗が一覧表示され、そのままA4横の配布PDFにも出力できます</p>

                        <div class="mt-4 border border-slate-700 rounded-2xl overflow-hidden bg-slate-950 shadow-lg">
                            <img src="{{ asset('images/manual/05_timetable_matrix.png') }}"
                                alt="本部マトリクス画面"
                                class="w-full max-h-[340px] object-cover object-top">
                        </div>
                        <div class="mt-3 flex items-center justify-between text-xs text-slate-400">
                            <span>💡 遅れや人員の過不足が一目で分かり、本部で落ち着いて調整できます。印刷した紙でも同じ形で見られます。</span>
                        </div>
                    </div>
                </div>

                <!-- スライド 11: 活用イメージ② スマホ「マイシフト」（任意・お試し） -->
                <div class="slide-content hidden" data-title="活用イメージ②: スマホ「マイシフト」（任意補助）" data-section="第3部: 実画面イメージ">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">UI Preview 02</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">将来使える任意機能：ログイン不要のスマホ「マイシフト」</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">今年（第35回）は強制なしのお試し紹介に留め、一般会員50名への展開は2028年以降に紙併用で検討します</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4 items-center">
                            <div class="border border-slate-700 rounded-2xl overflow-hidden bg-slate-950 p-2 shadow-lg">
                                <img src="{{ asset('images/manual/11_myshift_mobile.png') }}"
                                    alt="現場マイシフト実画面"
                                    class="w-full max-h-[320px] object-contain mx-auto">
                            </div>
                            <div class="space-y-4 text-xs sm:text-sm text-slate-300">
                                <div class="bg-slate-800/80 p-4 rounded-xl border border-slate-700">
                                    <div class="font-bold text-white mb-1">🔑 ID・パスワードは一生不要</div>
                                    <p class="text-slate-400 text-xs">アプリのインストールもログインも不要。QRコードを読み取るだけで自分専用の予定が見られます。</p>
                                </div>
                                <div class="bg-emerald-950/40 p-4 rounded-xl border border-emerald-700/50">
                                    <div class="font-bold text-emerald-300 mb-1">🗓️ 段階導入の位置づけ</div>
                                    <p class="text-slate-300 text-xs">今年（第35回）は<strong class="text-white">「こんなこともできます」という紹介のみ</strong>。見たい人だけ任意で使える補助機能です。</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 12: 活用イメージ③ QR付き会員証／スタッフ証 -->
                <div class="slide-content hidden" data-title="活用イメージ③: QR付き会員証／スタッフ証" data-section="第3部: 実画面イメージ">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">UI Preview 03</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">名簿からA4用紙8面付けで自動印刷：QR付き会員証／スタッフ証</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">まずは幹事の皆様（約20名）へ会員証をお配りし、「こんな画面も見られます」を体験いただく予定です</p>

                        <div class="mt-4 border border-slate-700 rounded-2xl overflow-hidden bg-slate-950 shadow-lg">
                            <img src="{{ asset('images/manual/09_staff_print_cards.png') }}"
                                alt="スタッフ証印刷画面"
                                class="w-full max-h-[340px] object-cover object-top">
                        </div>
                        <div class="mt-3 text-xs text-slate-400">
                            <span>💡 氏名・所属・個別QRコードを自動印字。普段は名札として使え、興味のある方だけスマホで読み取れます（必須運用ではありません）。</span>
                        </div>
                    </div>
                </div>

                <!-- スライド 13: 幹事にお願いしたい「3つの情報」 -->
                <div class="slide-content hidden" data-title="幹事にお願いしたい「3つの情報」" data-section="第4部: ご協力のお願い">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-amber-400 font-bold uppercase tracking-wider mb-1">Requests</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">幹事の皆様に教えていただきたい「3つの情報」</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">各部会・リーダーの皆様がお持ちの計画やルールを共有してください（システムへの直接入力は不要です）</p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                            <div class="bg-slate-800/90 border-2 border-indigo-500/50 p-5 rounded-2xl">
                                <div class="text-indigo-400 font-black text-sm mb-1">① 運行・手順情報</div>
                                <h3 class="font-bold text-base text-white">何時に・どこで・何をするか</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    前日設営、当日本番（通行止め開始・解除前後、ござ市開始・終了前後）、撤収に至るタスクの流れと手順。
                                </p>
                            </div>
                            <div class="bg-slate-800/90 border-2 border-indigo-500/50 p-5 rounded-2xl">
                                <div class="text-indigo-400 font-black text-sm mb-1">② 人員・担当班情報</div>
                                <h3 class="font-bold text-base text-white">誰が・どの班で参加予定か</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    担当スタッフ・協力者の氏名、フリガナ、所属、参加予定日・担当班。
                                    <strong class="text-amber-300 block mt-1">※個人連絡先はシステムに登録しません</strong>
                                </p>
                            </div>
                            <div class="bg-slate-800/90 border-2 border-indigo-500/50 p-5 rounded-2xl">
                                <div class="text-indigo-400 font-black text-sm mb-1">③ 機材・場所ルール</div>
                                <h3 class="font-bold text-base text-white">何がどこにあり、どんな制約があるか</h3>
                                <p class="text-xs text-slate-300 mt-2 leading-relaxed">
                                    台車・カラーコーン・交通整理用の棒・消耗品等の配置と持ち出しルール、1・2日目で異なる搬入出の場所と時間、駐車場の時間制約。
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 14: 具体的な情報例 -->
                <div class="slide-content hidden" data-title="ご提供いただきたい情報例" data-section="第4部: ご協力のお願い">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-amber-400 font-bold uppercase tracking-wider mb-1">Details</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">具体的な内容例（日常メモのままでOKです）</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">きれいな清書は不要です。決まっている範囲から教えてください</p>

                        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-700 bg-slate-800/60 text-xs sm:text-sm">
                            <table class="w-full text-left">
                                <thead class="bg-slate-800 text-slate-300 font-bold border-b border-slate-700">
                                    <tr>
                                        <th class="p-3 w-1/4">項目</th>
                                        <th class="p-3">教えていただきたい具体例</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-700/60 text-slate-300">
                                    <tr>
                                        <td class="p-3 font-bold text-indigo-300">① 運行・タスク</td>
                                        <td class="p-3">
                                            ・前日設営の開始時間と手順（看板設置、テント組み立て、レンタル立会等）<br>
                                            ・車両通行止め開始・解除前後の最優先配置と手順<br>
                                            ・ござ市開始・終了前後の通り状況変化に合わせた人員指示手順
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="p-3 font-bold text-indigo-300">② 人員・担当班</td>
                                        <td class="p-3">
                                            ・スタッフの氏名、フリガナ、所属部会・団体（個人連絡先は登録しません）<br>
                                            ・参加予定日（前日・1日目・2日目）と担当班、集合場所や副班長
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="p-3 font-bold text-indigo-300">③ 機材・場所</td>
                                        <td class="p-3">
                                            ・台車、カラーコーン、交通整理用の棒（誘導棒）の定位置と持ち出しルール<br>
                                            ・ニッパー、ガムテープなどよく使われる備品・消耗品の保管場所<br>
                                            ・1日目と2日目で異なる資機材搬入・搬出の場所・時間・順序<br>
                                            ・カラーコーン保管場所（番所地下等）、貸切駐車場3箇所の利用可能時間帯と鍵の担当者
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- スライド 15: 負担ゼロ＆安心の3大ガード -->
                <div class="slide-content hidden" data-title="負担ゼロ＆安心の3大ガード" data-section="第4部: ご協力のお願い">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-emerald-400 font-bold uppercase tracking-wider mb-1">Support &amp; Safety</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">負担ゼロ＆安心してお任せいただくための3大ガード</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">入力の手間・個人情報・当日の通信トラブルへの備えを先に固めています</p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                            <div class="bg-indigo-950/40 border border-indigo-700/60 p-5 rounded-2xl">
                                <div class="text-2xl mb-2">💻</div>
                                <h3 class="font-bold text-sm text-indigo-300 mb-2">① 入力は私が代行</h3>
                                <ul class="space-y-2 text-xs text-slate-300 leading-relaxed">
                                    <li>・手書きメモを写真でLINE送信OK</li>
                                    <li>・既存のExcel／Word／PDFをそのまま送付OK</li>
                                    <li>・口頭で15分ヒアリングでもOK</li>
                                    <li>・登録は私（佐藤）が代行。皆様はPDF確認のみ</li>
                                </ul>
                            </div>
                            <div class="bg-amber-950/30 border border-amber-600/50 p-5 rounded-2xl">
                                <div class="text-2xl mb-2">🔒</div>
                                <h3 class="font-bold text-sm text-amber-300 mb-2">② 個人情報を最小限に保護</h3>
                                <ul class="space-y-2 text-xs text-slate-300 leading-relaxed">
                                    <li>・スタッフの個人連絡先は非保持設計</li>
                                    <li>・管理画面は認証保護＆権限分離</li>
                                    <li>・閲覧専用アカウントは機微情報を自動マスク</li>
                                    <li>・定期バックアップでデータ消失を防止</li>
                                </ul>
                            </div>
                            <div class="bg-emerald-950/40 border border-emerald-700/60 p-5 rounded-2xl">
                                <div class="text-2xl mb-2">🖨️</div>
                                <h3 class="font-bold text-sm text-emerald-300 mb-2">③ 紙の印刷物を正本確保</h3>
                                <ul class="space-y-2 text-xs text-slate-300 leading-relaxed">
                                    <li>・本番2週間前に確定版PDFを一括固定</li>
                                    <li>・印刷物一式を常に最終防衛線として用意</li>
                                    <li>・屋外の電波混雑や端末故障時も安心</li>
                                    <li>・万一のサーバー障害でも祭りは止まらない</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 16: 第35回（2027年）の進め方と4か年の見通し -->
                <div class="slide-content hidden" data-title="第35回（2027年）の進め方と4か年の見通し" data-section="第5部: 今後の進め方">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-1">Roadmap</div>
                        <h2 class="text-xl sm:text-3xl font-extrabold text-white">第35回（2027年）の進め方と、4か年の見通し</h2>
                        <p class="text-xs sm:text-sm text-slate-400 mt-1">今年はまず紙とPDFで価値を実感いただき、4回開催を使ってゆっくり育てます</p>

                        <div class="mt-6 space-y-3 text-xs sm:text-sm">
                            <div class="bg-slate-800/80 border border-indigo-500/50 p-4 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                    <span class="bg-indigo-600 text-white font-bold px-2 py-0.5 rounded text-xs">Step 1</span>
                                    <span class="font-bold text-white">2027年4月〜5月（春）</span>
                                    <span class="text-slate-300">情報共有の受付、入力代行、負担の大きい1〜2部会で個別デモ、幹事へQR会員証のお試し配布</span>
                                </div>
                                <span class="text-xs text-indigo-300 font-bold shrink-0">紙PDF＋紹介</span>
                            </div>
                            <div class="bg-slate-800/80 border border-slate-700 p-4 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                    <span class="bg-slate-700 text-slate-200 font-bold px-2 py-0.5 rounded text-xs">Step 2</span>
                                    <span class="font-bold text-white">2027年6月〜8月（夏）</span>
                                    <span class="text-slate-300">資機材・レンタル内訳、ござ市審査・許可証・保健所届出、白地図・来場者マップのPDF連動</span>
                                </div>
                                <span class="text-xs text-sky-300 font-bold shrink-0">実務連動</span>
                            </div>
                            <div class="bg-emerald-950/40 border border-emerald-500/40 p-4 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                    <span class="bg-emerald-600 text-white font-bold px-2 py-0.5 rounded text-xs">Step 3</span>
                                    <span class="font-bold text-white">2027年9月〜10月10日〜11日</span>
                                    <span class="text-slate-300">確定版PDF一括固定＆印刷物用意、紙を正本としたハイブリッド運行で安全に本番完走</span>
                                </div>
                                <span class="text-xs text-emerald-300 font-bold shrink-0">第35回本番</span>
                            </div>
                            <div class="bg-slate-800/60 border border-slate-700/80 p-4 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                    <span class="bg-slate-700 text-slate-300 font-bold px-2 py-0.5 rounded text-xs">Step 4</span>
                                    <span class="font-bold text-white">2028年〜2030年（第36〜38回）</span>
                                    <span class="text-slate-300">次年度複製で準備短縮 → 希望幹事の閲覧・一般会員QRを任意開放 → 協力幹事と分担定着</span>
                                </div>
                                <span class="text-xs text-slate-400 font-bold shrink-0">段階定着</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- スライド 17: まとめ -->
                <div class="slide-content hidden" data-title="まとめ: まずは紙とPDFが便利になるところから" data-section="第5部: 今後の進め方">
                    <div class="max-w-4xl mx-auto text-center py-6">
                        <div class="text-xs text-indigo-400 font-bold uppercase tracking-wider mb-2">Conclusion</div>
                        <h2 class="text-2xl sm:text-4xl font-black text-white tracking-tight">
                            まずは「紙とPDFが便利になる」ところから。<br>
                            誰もがゆとりを持って楽しめるまつりへ
                        </h2>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-8 text-left">
                            <div class="bg-slate-800/80 p-5 rounded-2xl border border-slate-700">
                                <div class="text-xl mb-1">📄</div>
                                <div class="font-bold text-white text-sm">操作不要・紙のままでOK</div>
                                <p class="text-xs text-slate-400 mt-1">ログイン強制はありません。見やすく修正の速い資料をお届けすることが今年のゴールです。</p>
                            </div>
                            <div class="bg-slate-800/80 p-5 rounded-2xl border border-slate-700">
                                <div class="text-xl mb-1">💎</div>
                                <div class="font-bold text-white text-sm">現場ノウハウは最大の資産</div>
                                <p class="text-xs text-slate-400 mt-1">各部会・リーダーの皆様がお持ちの計画やルールこそが、安全な運営を支える財産です。</p>
                            </div>
                            <div class="bg-slate-800/80 p-5 rounded-2xl border border-slate-700">
                                <div class="text-xl mb-1">🤝</div>
                                <div class="font-bold text-white text-sm">入力は私が代行</div>
                                <p class="text-xs text-slate-400 mt-1">難しい作業はありません。まずはお手元のメモや既存Excelをお寄せください。</p>
                            </div>
                        </div>

                        <div class="mt-8 p-4 bg-indigo-950/60 border border-indigo-500/40 rounded-2xl max-w-2xl mx-auto">
                            <p class="text-sm sm:text-base font-bold text-indigo-200">
                                「今年みんなで情報を整えれば、来年からはずっと楽になります」<br>
                                どうか無理のない範囲でご協力をお願いいたします！
                            </p>
                        </div>
                    </div>
                </div>

                <!-- スライド 18: 質疑応答・よくあるご懸念 -->
                <div class="slide-content hidden" data-title="ご意見・ご質問（よくあるご懸念）" data-section="質疑応答">
                    <div class="max-w-4xl mx-auto text-center py-6">
                        <span class="text-4xl mb-3 inline-block">💬</span>
                        <h2 class="text-2xl sm:text-4xl font-black text-white">ご清聴ありがとうございました</h2>
                        <p class="text-sm sm:text-base text-slate-300 mt-2">ご質問・ご懸念点、どんな小さなことでもお聞かせください</p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-8 text-left text-xs sm:text-sm">
                            <div class="bg-slate-800/70 p-4 rounded-xl border border-slate-700">
                                <div class="font-bold text-emerald-300 mb-1">Q. ITが苦手・見る時間がない</div>
                                <p class="text-xs text-slate-300 leading-relaxed">→ 全く問題ありません。最後まで紙とPDFを受け取るだけで100%運営に参加いただけます。</p>
                            </div>
                            <div class="bg-slate-800/70 p-4 rounded-xl border border-slate-700">
                                <div class="font-bold text-indigo-300 mb-1">Q. 担当者が直前まで決まらない</div>
                                <p class="text-xs text-slate-300 leading-relaxed">→ 未確定の枠は空けて仮置きし、決まった時点で差し替え印刷できるので大丈夫です。</p>
                            </div>
                            <div class="bg-slate-800/70 p-4 rounded-xl border border-slate-700">
                                <div class="font-bold text-amber-300 mb-1">Q. まずは一部の部会だけ試せる？</div>
                                <p class="text-xs text-slate-300 leading-relaxed">→ 大歓迎です。ござ市・資機材レンタル・行政届出など負担の重い所から個別にお手伝いします。</p>
                            </div>
                        </div>

                        <div class="mt-6 inline-flex items-center space-x-2 bg-slate-800/70 border border-slate-700 px-4 py-2 rounded-full text-xs text-slate-300">
                            <span>📮 情報の送付先：幹事会LINEグループ、または佐藤宛てにお気軽にお送りください</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ========================================================= -->
            <!-- 発表者用トークスクリプト (画面下部アコーディオン) -->
            <!-- ========================================================= -->
            <div id="speakerNotesArea" class="mt-6 pt-4 border-t border-slate-800 bg-slate-950/80 -mx-4 sm:-mx-8 -mb-4 sm:-mb-8 p-4 sm:p-6 transition-all duration-200">
                <div class="flex items-center justify-between text-xs text-amber-400 font-bold mb-2">
                    <div class="flex items-center space-x-2">
                        <span>🎙️</span>
                        <span>発表者用トークスクリプト（このスライドでの語りかけ）</span>
                    </div>
                    <span class="text-[10px] text-slate-500 font-normal">プロジェクター全画面時は非表示にできます (キー: N)</span>
                </div>
                <div id="speakerNotesText" class="text-xs sm:text-sm text-amber-200/90 leading-relaxed max-h-32 overflow-y-auto pr-2">
                    <!-- JSで現在スライドのスクリプトを注入 -->
                </div>
            </div>

        </div>

        <!-- 印刷用 全スライド一覧 (画面上は非表示、印刷時のみブロック表示) -->
        <div class="hidden print:block space-y-8 mt-8">
            <!-- 印刷CSS制御用 -->
        </div>

    </div>

    @vite(['resources/js/presentation.js'])
</x-layouts.app>
