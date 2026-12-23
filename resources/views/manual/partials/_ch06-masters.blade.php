<!-- ========================================== -->
<!-- 第6章: マスター・資機材・設定・権限 -->
<!-- ========================================== -->
<section id="sec-masters" class="manual-section bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs space-y-6">
    <div>
        <div class="flex items-center space-x-2 text-amber-600 font-bold text-xs uppercase tracking-wider mb-1">
            <span>Chapter 06</span>
            <span>•</span>
            <span>Master Data, Equipment &amp; Settings</span>
        </div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">第6章 マスター・設定（スタッフ・組織・出店者・資機材・会場・権限）</h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">
            左サイドバー「🗂️ マスター・設定」配下の4グループは、各サブ画面上部のタブバーで横断的に切り替えながら保守できます。
        </p>
    </div>

    <!-- 6.1 スタッフ・組織・担当班 -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">👷 6.1 スタッフ名簿・QR名札・Webセルフ登録・組織管理・担当班</h3>
            <div class="flex items-center gap-2 font-mono text-xs">
                <a href="{{ route('staff.index') }}" class="text-indigo-600 hover:underline">/staff ↗</a>
                <a href="{{ route('organizations.index') }}" class="text-indigo-600 hover:underline">/organizations ↗</a>
                <a href="{{ route('sections.index') }}" class="text-indigo-600 hover:underline">/sections ↗</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @include('manual.partials._screenshot', [
                'image' => '08_staff_index.png',
                'alt' => 'スタッフ名簿管理画面の実画面キャプチャ',
                'caption' => 'スタッフ名簿 (/staff)',
                'windowTitle' => '【実画面】スタッフ名簿・セルフ登録管理 (/staff)',
            ])
            @include('manual.partials._screenshot', [
                'image' => '09_staff_print_cards.png',
                'alt' => 'スタッフ名札カード印刷プレビューの実画面キャプチャ',
                'caption' => 'スタッフ名札カード印刷 (QR付き)',
                'windowTitle' => '【実画面】QR付きスタッフ名札カード（A4 8面）',
            ])
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">🌐 Webセルフ登録（/join）と締切管理</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    スタッフ名簿上部のバーで受付ON/OFF・開始/締切日時を設定でき、案内文をワンクリックコピーして配布可能。氏名＋カナによる自動名寄せで重複登録を防ぎます。
                </p>
            </div>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">🪪 QR名札・トークン再発行・CSV出力</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    A4 8面のQR付き名札を一括／単一印刷でき、名簿PDF（2段組）やCSV出力に対応。名札紛失時は<strong>アクセストークン再発行</strong>で旧QRを即時無効化できます。
                </p>
            </div>
            <div class="p-3.5 bg-indigo-50/70 border border-indigo-200 rounded-xl space-y-1">
                <div class="font-bold text-indigo-950">🏛️ 組織管理 &amp; 担当班マスター</div>
                <p class="text-[11px] text-indigo-900 leading-relaxed">
                    実行委員会の部門・係・役員体制を一覧＆組織図ツリーで管理し、組織図PDF・所属スタッフPDFを出力。担当班マスターで班の階層・アイコンを定義します。
                </p>
            </div>
        </div>
    </div>

    <!-- 6.2 出店者・料金設定 -->
    <div class="pt-4 border-t border-slate-200 space-y-2 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">🏪 6.2 出展・出店者マスター &amp; 料金・貸出単価設定</h3>
            <div class="flex items-center gap-2 font-mono text-xs">
                <a href="{{ route('vendors.index') }}" class="text-indigo-600 hover:underline">/vendors ↗</a>
                <a href="{{ route('goza.pricing.index') }}" class="text-indigo-600 hover:underline">/goza/pricing ↗</a>
            </div>
        </div>
        <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 leading-relaxed space-y-1">
            <p>
                出展者マスターでは屋号・連絡先・業種・電気/火気要件を台帳化し、<strong>CSV入出力</strong>に対応しています。さらに各出店者に<strong>評価履歴</strong>および<strong>相性・配置関係（隣接NG／推奨等）</strong>を記録でき、毎年の配置検討・審査に活かせます。
            </p>
            <p>
                隣接タブの「料金・貸出単価設定」では、出店料（加盟店・一般）・貸出品・当日販売品の現行単価を随時改定できます（過去確定分は改定の影響を受けません）。
            </p>
        </div>
    </div>

    <!-- 6.3 機材・拠点・会場 -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">📦 6.3 資機材台帳・年次必要数/在庫管理・レンタル料金・拠点/会場マスター</h3>
            <div class="flex flex-wrap items-center gap-2 font-mono text-xs">
                <a href="{{ route('equipments.index') }}" class="text-indigo-600 hover:underline">/equipments ↗</a>
                <a href="{{ route('equipments.requirements.index') }}" class="text-indigo-600 hover:underline">/requirements ↗</a>
                <a href="{{ route('equipments.rentals.index') }}" class="text-indigo-600 hover:underline">/rentals ↗</a>
            </div>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '17_equipment_requirements.png',
            'alt' => '年次 資機材必要数・在庫管理画面の実画面キャプチャ',
            'caption' => '年次 資機材必要数・在庫管理 (/equipments/requirements)',
            'windowTitle' => '【実画面】年次 資機材必要数・在庫管理 (/equipments/requirements)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">📦 機材台帳（CSV入出力）</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">実行委員会保有・レンタル・私物の3区分で数量・単位・保管場所を管理。CSV一括取込/出力に対応しています。</p>
            </div>
            <div class="p-3.5 bg-amber-50/70 border border-amber-200 rounded-xl space-y-1">
                <div class="font-bold text-amber-950">🔄 年次必要数・在庫 &amp; レンタル料金</div>
                <p class="text-[11px] text-amber-900 leading-relaxed">「自動算定反映」でござ市貸出・ブース設備・カラーコーン配置図の必要数を集計。過去回次コピー、在庫過不足確認、<a href="{{ route('equipments.rentals.index') }}" class="text-indigo-600 underline">レンタル数量・料金</a>の内訳書PDF/CSV出力に対応。</p>
            </div>
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">📍 拠点・エリア・白地図マスター</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    <a href="{{ route('locations.index') }}" class="text-indigo-600 underline">拠点管理</a>（利用時間帯・交通規制・拠点タイプ定義）、<a href="{{ route('areas.index') }}" class="text-indigo-600 underline">エリアマスター</a>、<a href="{{ route('site-base-maps.index') }}" class="text-indigo-600 underline">白地図マスター</a>（CAD SVG・縮尺）を保守します。
                </p>
            </div>
        </div>
    </div>

    <!-- 6.4 開催回次・運行日程・ユーザー管理 -->
    <div class="pt-4 border-t border-slate-200 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-slate-900">🗓️ 6.4 開催回次・運行日程・ユーザー管理（権限設定）</h3>
            <div class="flex flex-wrap items-center gap-2 font-mono text-xs">
                <a href="{{ route('festival-editions.index') }}" class="text-indigo-600 hover:underline">/festival-editions ↗</a>
                <a href="{{ route('timetables.index') }}" class="text-indigo-600 hover:underline">/timetables ↗</a>
                <a href="{{ route('users.index') }}" class="text-indigo-600 hover:underline">/users ↗</a>
            </div>
        </div>

        @include('manual.partials._screenshot', [
            'image' => '10_users.png',
            'alt' => 'ユーザー管理画面の実画面キャプチャ',
            'caption' => 'ユーザー管理・権限一覧 (/users)',
            'windowTitle' => '【実画面】ユーザー管理・3ロール権限設定 (/users)',
        ])

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                <div class="font-bold text-slate-900">開催回次管理 &amp; 運行日程管理</div>
                <p class="text-[11px] text-slate-600 leading-relaxed">
                    毎年の開催回次（開催年・回次番号・ステータス）を登録し、各開催日の運行日程（対象日・道路交通規制時間・まつり開催時間帯）を作成します。上部コンテキストバーの選択肢はここに連動します。
                </p>
            </div>
            <div class="p-3.5 bg-purple-50/70 border border-purple-200 rounded-xl space-y-1">
                <div class="font-bold text-purple-950">ユーザー追加・3ロール切替（管理者専用）</div>
                <p class="text-[11px] text-purple-900 leading-relaxed">
                    本部アカウントを新規作成し、<strong>管理者</strong>・<strong>オペレーター</strong>・<strong>閲覧者</strong>の3ロールおよび有効/無効ステータスを管理します。異動や退職時は削除せず無効化することで操作履歴を保全できます。
                </p>
            </div>
        </div>
    </div>
</section>
