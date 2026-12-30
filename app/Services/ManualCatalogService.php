<?php

namespace App\Services;

use App\Enums\PdfReportCategory;
use App\Enums\PdfReportKey;
use App\Enums\SiteMapType;
use App\Enums\UserRole;
use App\Models\User;

class ManualCatalogService
{
    /**
     * 操作マニュアル画面表示用の全カタログ・目次データを構築する
     *
     * @return array{
     *     tocItems: list<array{id: string, badge: string, label: string, title: string, isHighlight: bool}>,
     *     pdfReportGroups: list<array{
     *         category: PdfReportCategory,
     *         reports: list<array{
     *             key: string,
     *             label: string,
     *             paperLabel: string,
     *             purpose: string,
     *             specSummary: string,
     *             scopeLabel: string,
     *             scopeBadgeClasses: string,
     *             supportsSensitive: bool,
     *             supportsPreview: bool
     *         }>
     *     }>,
     *     totalPdfReportTypes: int,
     *     siteMapTypes: list<SiteMapType>,
     *     userRoles: list<UserRole>,
     *     canViewDeploymentGuide: bool
     * }
     */
    public function buildViewData(?User $user = null): array
    {
        $canViewDeploymentGuide = $user !== null && ($user->isAdmin() || $user->isOperator());
        $tocItems = [
            [
                'id' => 'sec-feature-catalog',
                'badge' => '一覧',
                'label' => '全機能一覧・画面カタログ',
                'title' => '全機能一覧・画面カタログ',
                'isHighlight' => true,
            ],
            [
                'id' => 'sec-scenarios',
                'badge' => '実践',
                'label' => 'シナリオ別操作手順 (10選)',
                'title' => 'シナリオ別操作手順ガイド',
                'isHighlight' => true,
            ],
            [
                'id' => 'sec-overview',
                'badge' => '第1章',
                'label' => '概要・画面構成・権限・共通機能',
                'title' => 'システム概要・画面構成・権限・共通機能',
                'isHighlight' => false,
            ],
            [
                'id' => 'sec-home-command',
                'badge' => '第2章',
                'label' => 'ホーム・司令塔・帳票センター',
                'title' => 'ホーム・司令塔・帳票センター',
                'isHighlight' => false,
            ],
            [
                'id' => 'sec-operations',
                'badge' => '第3章',
                'label' => 'タスク管理・進行表・人員配置',
                'title' => '運行・人員（タスク管理・当日進行表・人員配置）',
                'isHighlight' => false,
            ],
            [
                'id' => 'sec-goza',
                'badge' => '第4章',
                'label' => 'ござ市運営ライフサイクル',
                'title' => 'ござ市運営ライフサイクル',
                'isHighlight' => false,
            ],
            [
                'id' => 'sec-maps',
                'badge' => '第5章',
                'label' => '会場図面・白地図・来場者マップ',
                'title' => '会場図面・統合白地図・来場者マップ',
                'isHighlight' => false,
            ],
            [
                'id' => 'sec-masters',
                'badge' => '第6章',
                'label' => 'マスター・資機材・設定・権限',
                'title' => 'マスター・資機材・設定・権限',
                'isHighlight' => false,
            ],
            [
                'id' => 'sec-myshift',
                'badge' => '第7章',
                'label' => '現場マイシフト＆班長コンソール',
                'title' => '現場モバイル・マイシフト＆班長コンソール',
                'isHighlight' => false,
            ],
            [
                'id' => 'sec-reports',
                'badge' => '第8章',
                'label' => '帳票・PDF・CSV・iCal 総覧',
                'title' => '帳票・PDF・CSV・iCal 出力総覧',
                'isHighlight' => false,
            ],
            [
                'id' => 'sec-faq',
                'badge' => '付録',
                'label' => 'よくある質問＆トラブル対応',
                'title' => 'よくある質問（FAQ）＆トラブル対応',
                'isHighlight' => false,
            ],
        ];

        if ($canViewDeploymentGuide) {
            $tocItems[] = [
                'id' => 'sec-deploy',
                'badge' => '運用',
                'label' => '本番デプロイ・サーバー運用手順',
                'title' => '付録2 本番環境デプロイ・サーバー運用手順',
                'isHighlight' => false,
            ];
            $tocItems[] = [
                'id' => 'sec-backup',
                'badge' => '運用',
                'label' => '本番DBバックアップ・リストア手順',
                'title' => '付録3 本番DB自動バックアップ・リストア運用手順',
                'isHighlight' => false,
            ];
        }

        $reportsByCategory = [];
        foreach (PdfReportCategory::cases() as $category) {
            $reportsByCategory[$category->value] = [];
        }

        $allReportKeys = PdfReportKey::cases();
        foreach ($allReportKeys as $reportKey) {
            $scope = $reportKey->scope();
            $reportsByCategory[$reportKey->category()->value][] = [
                'key' => $reportKey->value,
                'label' => $reportKey->label(),
                'paperLabel' => $reportKey->paperLabel(),
                'purpose' => $reportKey->purpose(),
                'specSummary' => $reportKey->specSummary(),
                'scopeLabel' => $scope->label(),
                'scopeBadgeClasses' => $scope->badgeClasses(),
                'supportsSensitive' => $reportKey->supportsSensitiveFlag(),
                'supportsPreview' => $reportKey->supportsPreview(),
            ];
        }

        $pdfReportGroups = [];
        foreach (PdfReportCategory::cases() as $category) {
            $pdfReportGroups[] = [
                'category' => $category,
                'reports' => $reportsByCategory[$category->value],
            ];
        }

        return [
            'tocItems' => $tocItems,
            'pdfReportGroups' => $pdfReportGroups,
            'totalPdfReportTypes' => count($allReportKeys),
            'siteMapTypes' => SiteMapType::cases(),
            'userRoles' => UserRole::cases(),
            'canViewDeploymentGuide' => $canViewDeploymentGuide,
        ];
    }
}
