<?php

namespace App\Enums;

enum PdfReportKey: string
{
    case Schedules = 'schedules';
    case OrganizationChart = 'organization_chart';
    case OrganizationStaffList = 'organization_staff_list';
    case StaffList = 'staff_list';
    case StaffCards = 'staff_cards';

    case TimetableMatrix = 'timetable_matrix';
    case Sections = 'sections';
    case TimetableAssignments = 'timetable_assignments';
    case SectionRollCall = 'section_roll_call';

    case EquipmentRequirements = 'equipment_requirements';
    case RentalOrder = 'rental_order';
    case RentalOrderBreakdown = 'rental_order_breakdown';

    case GozaApplications = 'goza_applications';
    case GozaRoster = 'goza_roster';
    case GozaPermits = 'goza_permits';
    case GozaHealthCenter = 'goza_health_center';
    case GozaReceptionLedger = 'goza_reception_ledger';
    case GozaEquipmentHandover = 'goza_equipment_handover';
    case GozaSetupPatrol = 'goza_setup_patrol';
    case GozaExtraBagSales = 'goza_extra_bag_sales';

    case SiteMap = 'site_map';
    case VisitorMap = 'visitor_map';

    public function label(): string
    {
        return match ($this) {
            self::Schedules => '年間スケジュール一覧',
            self::OrganizationChart => '組織図',
            self::OrganizationStaffList => '組織別所属スタッフ一覧',
            self::StaffList => 'スタッフ一覧（2段組）',
            self::StaffCards => 'スタッフ名札カード（QR付き）',
            self::TimetableMatrix => '進行表マトリクス（タイムテーブル）',
            self::Sections => '担当班体制一覧',
            self::TimetableAssignments => '班別人員配置・応援一覧表',
            self::SectionRollCall => '班別 現場点呼表（全班一括）',
            self::EquipmentRequirements => '年次 資機材必要数・在庫一覧表',
            self::RentalOrder => 'レンタル資機材 数量・レンタル料内訳書',
            self::RentalOrderBreakdown => 'レンタル資機材 数量・レンタル料内訳表',
            self::GozaApplications => 'ござ市 申込一覧表（ブース・設備登録用）',
            self::GozaRoster => 'ござ市 出店・機材・料金一覧',
            self::GozaPermits => 'ござ市 出店許可証 一括出力',
            self::GozaHealthCenter => '保健所提出用 食品衛生・出店者明細一覧',
            self::GozaReceptionLedger => '① 当日受付・現金集金チェックシート',
            self::GozaEquipmentHandover => '② 備品貸出・返却チェックシート',
            self::GozaSetupPatrol => '③ 設営確認巡回チェックシート',
            self::GozaExtraBagSales => '④ 追加ゴミ袋販売・現金受領チェックシート',
            self::SiteMap => '統合白地図 図面ベクターPDF',
            self::VisitorMap => '来場者向けマップ PDF',
        };
    }

    public function category(): PdfReportCategory
    {
        return match ($this) {
            self::Schedules,
            self::OrganizationChart,
            self::OrganizationStaffList,
            self::StaffList,
            self::StaffCards => PdfReportCategory::Operations,

            self::TimetableMatrix,
            self::Sections,
            self::TimetableAssignments,
            self::SectionRollCall => PdfReportCategory::Timetable,

            self::EquipmentRequirements,
            self::RentalOrder,
            self::RentalOrderBreakdown => PdfReportCategory::Equipment,

            self::GozaApplications,
            self::GozaRoster,
            self::GozaPermits,
            self::GozaHealthCenter,
            self::GozaReceptionLedger,
            self::GozaEquipmentHandover,
            self::GozaSetupPatrol,
            self::GozaExtraBagSales => PdfReportCategory::Goza,

            self::SiteMap,
            self::VisitorMap => PdfReportCategory::Maps,
        };
    }

    public function scope(): PdfReportScope
    {
        return match ($this) {
            self::Schedules => PdfReportScope::CalendarYear,
            self::OrganizationChart,
            self::OrganizationStaffList => PdfReportScope::GlobalMaster,
            self::StaffList,
            self::StaffCards => PdfReportScope::StaffSwitchable,
            self::TimetableMatrix,
            self::SiteMap,
            self::VisitorMap => PdfReportScope::EditionMulti,
            default => PdfReportScope::EditionSingle,
        };
    }

    public function paperLabel(): string
    {
        return match ($this) {
            self::Schedules,
            self::TimetableMatrix,
            self::Sections,
            self::TimetableAssignments,
            self::RentalOrderBreakdown,
            self::GozaApplications,
            self::GozaRoster,
            self::GozaHealthCenter,
            self::GozaReceptionLedger,
            self::GozaEquipmentHandover,
            self::GozaSetupPatrol => 'A4横',

            self::OrganizationChart,
            self::OrganizationStaffList,
            self::StaffList,
            self::StaffCards,
            self::SectionRollCall,
            self::EquipmentRequirements,
            self::RentalOrder,
            self::GozaPermits,
            self::GozaExtraBagSales => 'A4縦',

            self::SiteMap => 'A3縦（可変）',
            self::VisitorMap => 'A3/B4/A4横',
        };
    }

    public function purpose(): string
    {
        return match ($this) {
            self::Schedules => '年間行事・準備会議・実施予定の全体共有および配布資料',
            self::OrganizationChart => '実行委員会の指揮系統・役員体制の共有および総会資料',
            self::OrganizationStaffList => '団体・部会ごとの所属メンバー確認および名簿配布',
            self::StaffList => 'ボランティア・スタッフ全体のコンパクト名簿',
            self::StaffCards => '当日着用の名札・スタッフ証印刷およびマイシフトQR案内',
            self::TimetableMatrix => '運行日ごとの時間軸×担当班の全体進行表（本部・現場配布）',
            self::Sections => '開催回次における担当班構成・役割分担の全体確認',
            self::TimetableAssignments => '開催回次・運行日別の配置計画および当日出欠・応援状況確認',
            self::SectionRollCall => '集合時の現場点呼・到着確認、班長による出欠チェック',
            self::EquipmentRequirements => '年次の資機材必要数・在庫過不足の棚卸および発注検討',
            self::RentalOrder => 'レンタル業者への発注確認・見積突合・予算決裁資料',
            self::RentalOrderBreakdown => 'ユーザー設定グループ／ブース・設備別のレンタル資機材配分・金額内訳確認資料',
            self::GozaApplications => '審査結果の横断確認およびブース・設備マスターへの手動転記',
            self::GozaRoster => '確定出店者の機材内訳・請求金額一覧および運営台帳',
            self::GozaPermits => '当日ブースに掲示する出店許可証の配布印刷',
            self::GozaHealthCenter => '保健所への届出・事前協議資料（A3配置図とセット提出）',
            self::GozaReceptionLedger => '当日受付でのチェックイン・現金集金・許可証交付・レジ締め',
            self::GozaEquipmentHandover => '朝の貸出備品引渡と夕方の回収・破損/未返却管理',
            self::GozaSetupPatrol => '開催前の設営基準・安全対策の巡回点検',
            self::GozaExtraBagSales => '開催中の追加ゴミ袋販売の随時記帳・現金受領管理',
            self::SiteMap => '会場設営・安全規制・搬入搬出計画・保健所提出用の高精細ベクター図面',
            self::VisitorMap => '来場者配布用の会場案内チラシ・ガイドマップ印刷',
        };
    }

    public function specSummary(): string
    {
        return match ($this) {
            self::Schedules => '日付・時間・名前・場所・担当・詳細の6列一覧表。該当西暦年の予定（期間跨ぎ含む）を時系列出力。',
            self::OrganizationChart => '階層ツリー図＋独立組織のマルチカラム配置。役員凡例付き（共通マスターの最新状態）。',
            self::OrganizationStaffList => '組織階層に応じた字下げ表示。No.・組織名・所属スタッフ・詳細の4列構成（共通マスター）。',
            self::StaffList => '省スペース2段組（最大60名/ページ）。「当該回次配置／全稼働」の切替に対応。',
            self::StaffCards => '1ページ8面（2列×4段）面付け。氏名・所属・マイシフトQRコードを印字（HTMLプレビュー対応）。',
            self::TimetableMatrix => '時間・道路・まつり＋担当班列のマトリクス表。タスクカード表示・2段ヘッダー対応。',
            self::Sections => '親子連番（1, 1-1等）付きの6列一覧。DomPDF実描画計測による行高統一レイアウト。',
            self::TimetableAssignments => '班別メンバー（出欠[ ]・区分）・一時応援/派遣・運用メモの6列構成（運行日指定可）。',
            self::SectionRollCall => '1班1ページ。点呼チェック・到着時刻・応援/飛び込み記入欄付き。',
            self::EquipmentRequirements => '実行委保有・レンタル品・個人持込の3セクション構成。算出内訳・年次メモ付き。',
            self::RentalOrder => '資機材明細・諸経費/値引き明細・小計/消費税/税込合計ブロック。',
            self::RentalOrderBreakdown => '左端に全体合計（資機材・労務費等・営業経費・値引き・税込合計）、右側に設定済みグループ／ブース・設備列を横展開（A4横・複数ページ自動分割）。',
            self::GozaApplications => '件数・区画数・請求合計サマリ＋申込明細＋末尾に貸出機材集計表。機微情報制御対応。',
            self::GozaRoster => '出店者情報に貸出機材品目ごとの数量列を横展開し、出店料・レンタル料・合計金額を表示。',
            self::GozaPermits => '確定申込ごとに許可証カードを出力。コマ番号枠・火気設定・会場遵守事項を集約。',
            self::GozaHealthCenter => '食品出店のみ抽出した10列明細（衛生区分・調理工程・責任者・手洗い・三方幕）。',
            self::GozaReceptionLedger => '両日統合チェック表＋末尾レジ突合集計表（①受付集金＋②別紙④転記）。',
            self::GozaEquipmentHandover => '1日目/2日目別の朝引渡・夕返却チェック表＋品目別出庫/回収総数チェック表。',
            self::GozaSetupPatrol => '1日目/2日目別の巡回点検表（ウエイト養生・三方幕・許可証掲示・指摘備考）。',
            self::GozaExtraBagSales => '現行販売単価ボックス・手書き販売記帳表・日計サマリ欄（別紙①への転記用）。',
            self::SiteMap => 'CPDF直接ベクター描画。ブース配置・カラーコーン・搬入搬出経路の各種図面と吹き出しメモ。',
            self::VisitorMap => 'CPDF直接ベクター描画。両面北南5列／マップ囲み6列／上下分割4列のテンプレートに連動。',
        };
    }

    public function supportsSensitiveFlag(): bool
    {
        return match ($this) {
            self::GozaApplications,
            self::GozaRoster,
            self::GozaHealthCenter,
            self::GozaReceptionLedger,
            self::GozaEquipmentHandover => true,
            default => false,
        };
    }

    /**
     * 常に機微情報（access_token等）を含み viewer への閲覧を禁止する帳票か
     */
    public function alwaysContainsSensitive(): bool
    {
        return $this === self::StaffCards;
    }

    public function supportsPreview(): bool
    {
        return match ($this) {
            self::StaffCards,
            self::TimetableMatrix,
            self::TimetableAssignments => true,
            default => false,
        };
    }

    public function targetType(): ?string
    {
        return match ($this) {
            self::TimetableMatrix => 'timetable',
            self::SiteMap => 'site_map',
            self::VisitorMap => 'visitor_map',
            default => null,
        };
    }

    public function requiresTarget(): bool
    {
        return $this->targetType() !== null;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
