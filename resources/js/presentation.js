import { showToast } from './utils/ui.js';

// まつり実行委員会 幹事会向けプレゼンテーション制御スクリプト（2027年春・第35回版）

document.addEventListener('DOMContentLoaded', () => {
    // 全18スライドのトークスクリプト定義
    const speakerNotes = [
        /* 01 */ "幹事の皆様、お忙しい本業の合間にまつりの準備にお力添えいただき本当にありがとうございます。本日は『新しいITシステムを使ってください』というお願いではありません。運行を見える化して私自身が適切な指示を出せるようにし、さらに皆様へお配りする紙やPDF資料をもっと見やすく整えるための、情報共有のご協力のお願いです。12〜15分ほどでお話しします。",
        /* 02 */ "本題に入る前に、3つだけお約束させてください。1つ目、ログインや新しい操作の強制は一切ありません。紙とPDFを受け取るだけで大丈夫です。2つ目、データ入力はすべて私・佐藤が代行しますので、皆様に打ち込んでいただく必要はありません。3つ目、4年かけて無理なく段階的に進めます。今年・第35回はまず『資料が見やすくて直しが速い』ところから始めたいと思います。",
        /* 03 */ "まず、当日の私の混乱状況を率直にお伝えします。現場では4つの負荷が重なっていました。1つ目は、待機場所が本陣受付のすぐ後ろで仕切りがなく、来場者・出店者・ボランティア・実行委員の方から常にお声がけをいただいたこと。2つ目は、その合間に紙の進行表とスマホの時計を見比べ続けていたこと。3つ目は、通行止めやござ市の節目で急に人員確保や指示出しに追われたこと。4つ目は、台車だけでなくカラーコーンや交通整理用の棒、ニッパー・ガムテープなどの問い合わせが本陣受付裏に集まり、日別の搬入出確認にも追われていたことです。",
        /* 04 */ "なぜこれほどバタバタしたのか。各リーダーの皆様は現場で的確に動いてくださっていますが、全体を並べて共有する仕組みがなく、加えて本陣受付裏という誰でも直接アクセスできる環境が重なったためです。突発的な応対や備品問い合わせで思考が分断され、節目ごとの確認が後手に回っていました。",
        /* 05 */ "そこで目指すのが、慣れた紙の配布物を主軸に残しながら、情報を1か所に集約する『紙×見える化』のハイブリッド運営です。急にデジタルへ切り替えるのではなく、本部で全体を見渡せるようにしつつ、幹事会や現場へは見やすい最新PDFをお届けする体制にしたいと考えています。",
        /* 06 */ "1つ目の実利です。情報を1か所に集めると、対面応対の合間でも現在地が一瞬で把握できます。通行止め開始・解除やござ市開始・終了といった通りの変化に対しても、15〜30分前の段階で余裕を持って配置を確認・指示でき、同じデータから班別の点呼表PDFもそのまま出せるようになります。",
        /* 07 */ "2つ目は、台車や各種備品、そして搬入出と駐車場の整理です。台車の勝手な持ち出し防止はもちろん、カラーコーン・交通整理用の棒・ニッパー・ガムテープなどの定位置を事前に共有しておけば、本陣受付裏への問い合わせ集中を防げます。1日目と2日目で異なる搬入出の段取りや、貸切駐車場3箇所の時間制約もあらかじめ揃えておけます。",
        /* 08 */ "3つ目は、各部会の『資料づくり・転記・届出』の手間軽減です。実はタイムテーブル以外にも、年間スケジュール、組織図、資機材・レンタル内訳、ござ市の出店許可証や保健所提出明細、当日受付シート、白地図・来場者マップまで全21種類のPDFを出力できます。特に事務作業が重い部会ほど、手書きやExcel転記の手間が減る実感を持っていただけると思います。",
        /* 09 */ "4つ目は来年への引き継ぎです。今年まとめたタイムテーブルや担当班、資機材、レンタル明細、ブース配置、来場者マップは、来年・第36回へそのまま叩き台として引き継げます。『去年どうだった？』と毎年ゼロから資料を探し直す負担がぐっと軽くなります。",
        /* 10 */ "ここからは実際の画面イメージです。まず本部全体マトリクス画面です。いただいた運行情報が時間軸×担当班で並び、全体の進捗や人員の過不足が一目で分かります。これをそのままA4横のPDFとして印刷して配ることもできます。",
        /* 11 */ "こちらは将来使える任意機能、スマホ用の『マイシフト』です。ログインやID・パスワードは一生不要で、QRコードを読み取るだけで自分の担当予定が見られます。ただし、今年・第35回は強制なしのお試し紹介に留めます。一般会員の皆様への任意展開は2028年以降に紙と併用しながら検討する予定です。",
        /* 12 */ "名簿情報があれば、A4用紙1枚に8面付けでQR付き会員証・スタッフ証を自動印刷できます。まずは幹事の皆様にお配りして、普段は名札として使いつつ、気が向いた方だけQRを読んで『こんな画面も見られるんだな』と体験いただく予定です。使わなくても全く支障はありません。",
        /* 13 */ "それではお願いしたい本題です。教えていただきたい情報は3つだけです。1つ目は担当業務の運行・手順。2つ目は参加予定の人員・担当班情報。なお、個人連絡先はシステムに登録しません。3つ目は台車や備品、日別搬入出、駐車場時間制約のルールです。直接入力いただく必要はありません。",
        /* 14 */ "具体的にはこのような内容です。きれいな清書は一切不要で、今お持ちの手帳メモや昨年の資料のままで大丈夫です。決まっている範囲から少しずつ教えていただければ幸いです。",
        /* 15 */ "負担ゼロと安心のための3大ガードです。1つ目、入力は私・佐藤が全面代行します。手書きメモを写真でLINE送信でも、既存Excel送付でも、15分ほどの口頭ヒアリングでも大歓迎です。2つ目、個人連絡先は持たず、認証保護と権限分離・定期バックアップで守ります。3つ目、本番2週間前に確定版PDFを一括固定して印刷物一式を用意しますので、電波混雑や万一の障害でも祭りは止まりません。",
        /* 16 */ "進め方の見通しです。今年・第35回は春に情報共有と一部部会での個別デモ・幹事会員証のお試し配布を行い、夏に資機材・ござ市・行政届出・図面のPDFを連動させ、9月以降は変更を凍結して10月10日〜11日の本番を紙主体で安全に完走します。その上で2028年〜2030年の3回をかけて、次年度複製や希望者の任意活用をゆっくり定着させます。",
        /* 17 */ "まとめです。操作やログインの強制はありません。今年はまず『配られる紙とPDFが見やすくて、直しが速い』という実利から始めさせてください。皆様の現場ノウハウこそがこのまつりの最大の資産です。入力は私が代行しますので、ぜひ無理のない範囲でご協力をお願いいたします。",
        /* 18 */ "ご清聴ありがとうございました。『ITが苦手で見る時間がない』という方は紙とPDF受取だけで全く問題ありません。『担当者が直前まで決まらない』という枠も仮置きで大丈夫です。『うちの部会だけまず試してみたい』というご相談も大歓迎です。どんな小さな疑問でも、ぜひお聞かせください。"
    ];

    let currentSlide = 0;
    const slides = document.querySelectorAll('.slide-content');
    const totalSlides = slides.length;
    if (totalSlides === 0) return;

    const slideSelect = document.getElementById('slideSelect');
    const toggleNotesBtn = document.getElementById('toggleNotesBtn');
    const toggleFullscreenBtn = document.getElementById('toggleFullscreenBtn');
    const printBtn = document.getElementById('printPresentationBtn');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const speakerNotesArea = document.getElementById('speakerNotesArea');
    const notesBtnText = document.getElementById('notesBtnText');
    const speakerNotesText = document.getElementById('speakerNotesText');
    const slideBadge = document.getElementById('slideBadge');
    const slideSectionName = document.getElementById('slideSectionName');
    const progressBar = document.getElementById('progressBar');
    const presentationContainer = document.getElementById('presentationContainer');
    const exitFullscreenBtn = document.getElementById('exitFullscreenBtn');

    let showSpeakerNotes = true;

    // セレクトボックスの初期化
    if (slideSelect) {
        slides.forEach((slide, idx) => {
            const opt = document.createElement('option');
            opt.value = idx;
            opt.text = `${String(idx + 1).padStart(2, '0')}. ${slide.getAttribute('data-title') || 'スライド ' + (idx + 1)}`;
            slideSelect.appendChild(opt);
        });

        slideSelect.addEventListener('change', (e) => {
            goToSlide(parseInt(e.target.value, 10));
        });
    }

    function updateSlideUI() {
        slides.forEach((slide, idx) => {
            if (idx === currentSlide) {
                slide.classList.remove('hidden');
            } else {
                slide.classList.add('hidden');
            }
        });

        const currentNum = String(currentSlide + 1).padStart(2, '0');
        const totalNum = String(totalSlides).padStart(2, '0');
        if (slideBadge) {
            slideBadge.innerText = `SLIDE ${currentNum} / ${totalNum}`;
        }

        const activeSlide = slides[currentSlide];
        if (slideSectionName && activeSlide) {
            const sectionName = activeSlide.getAttribute('data-section') || '';
            const titleName = activeSlide.getAttribute('data-title') || '';
            slideSectionName.innerText = `${sectionName} • ${titleName}`;
        }

        if (progressBar) {
            const percent = ((currentSlide + 1) / totalSlides) * 100;
            progressBar.style.width = `${percent}%`;
        }

        if (slideSelect) {
            slideSelect.value = currentSlide;
        }

        if (prevBtn) {
            prevBtn.disabled = (currentSlide === 0);
        }
        if (nextBtn) {
            nextBtn.disabled = (currentSlide === totalSlides - 1);
        }

        if (speakerNotesText) {
            speakerNotesText.innerText = speakerNotes[currentSlide] || "（このスライドの個別スクリプトはありません）";
        }
    }

    function nextSlide() {
        if (currentSlide < totalSlides - 1) {
            currentSlide++;
            updateSlideUI();
        }
    }

    function prevSlide() {
        if (currentSlide > 0) {
            currentSlide--;
            updateSlideUI();
        }
    }

    function goToSlide(index) {
        if (index >= 0 && index < totalSlides) {
            currentSlide = index;
            updateSlideUI();
        }
    }

    function toggleSpeakerNotes() {
        showSpeakerNotes = !showSpeakerNotes;
        if (speakerNotesArea && notesBtnText) {
            if (showSpeakerNotes) {
                speakerNotesArea.classList.remove('hidden');
                notesBtnText.innerText = '原稿ノート: ON';
            } else {
                speakerNotesArea.classList.add('hidden');
                notesBtnText.innerText = '原稿ノート: OFF';
            }
        }
    }

    function toggleFullscreen() {
        if (!presentationContainer) return;
        if (!document.fullscreenElement) {
            presentationContainer.requestFullscreen().catch(err => {
                showToast(`全画面表示エラー: ${err.message}`, 'error');
            });
        } else {
            document.exitFullscreen();
        }
    }

    function handleFullscreenChange() {
        const isFullscreen = !!document.fullscreenElement;

        // スライド内の全画面解除ボタンの表示・非表示切替
        if (exitFullscreenBtn) {
            if (isFullscreen) {
                exitFullscreenBtn.classList.remove('hidden');
                exitFullscreenBtn.classList.add('inline-flex');
            } else {
                exitFullscreenBtn.classList.add('hidden');
                exitFullscreenBtn.classList.remove('inline-flex');
            }
        }

        // 外側ツールバーのボタンテキスト切替
        if (toggleFullscreenBtn) {
            const btnSpan = toggleFullscreenBtn.querySelector('span:last-child');
            if (btnSpan) {
                btnSpan.innerText = isFullscreen ? '全画面解除' : '全画面投影';
            }
        }
    }

    // イベントリスナーの登録（CSP 違反となるインラインイベントハンドラを全廃）
    if (toggleNotesBtn) {
        toggleNotesBtn.addEventListener('click', toggleSpeakerNotes);
    }
    if (toggleFullscreenBtn) {
        toggleFullscreenBtn.addEventListener('click', toggleFullscreen);
    }
    if (exitFullscreenBtn) {
        exitFullscreenBtn.addEventListener('click', () => {
            if (document.fullscreenElement) {
                document.exitFullscreen().catch(err => {
                    console.error('全画面解除エラー:', err);
                });
            }
        });
    }
    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }
    if (prevBtn) {
        prevBtn.addEventListener('click', prevSlide);
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', nextSlide);
    }

    document.addEventListener('fullscreenchange', handleFullscreenChange);

    // キーボードショートカット
    document.addEventListener('keydown', (e) => {
        if (['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement.tagName)) return;

        if (e.key === 'ArrowRight' || e.key === 'PageDown' || e.key === ' ') {
            e.preventDefault();
            nextSlide();
        } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
            e.preventDefault();
            prevSlide();
        } else if (e.key === 'Home') {
            e.preventDefault();
            goToSlide(0);
        } else if (e.key === 'End') {
            e.preventDefault();
            goToSlide(totalSlides - 1);
        } else if (e.key.toLowerCase() === 'f') {
            e.preventDefault();
            toggleFullscreen();
        } else if (e.key.toLowerCase() === 'n') {
            e.preventDefault();
            toggleSpeakerNotes();
        }
    });

    // 初期表示UI更新
    updateSlideUI();
});
