<?php

namespace App\Services\SiteMap\Contracts;

use App\Enums\SiteMapType;
use App\Models\SiteMap;
use Dompdf\Adapter\CPDF;

interface SiteMapTypeHandlerInterface
{
    public function type(): SiteMapType;

    /**
     * エディタ初期描画用の種別固有データ一式を構築する
     *
     * @return array<string, mixed>
     */
    public function buildEditorPayload(SiteMap $siteMap): array;

    /**
     * 大きいプレビューモーダル用の描画データ・凡例・サマリーを構築する
     *
     * @return array<string, mixed>
     */
    public function buildPreviewPayload(SiteMap $siteMap): array;

    /**
     * 当該種別のPDFレイヤー（シンボル・経路・凡例等）を描画する
     *
     * @param  array<string, mixed>  $options
     */
    public function renderPdfLayer(CPDF $canvas, string $font, SiteMap $siteMap, array $options = []): void;

    /**
     * 図面削除後の後処理（年次機材必要数の再集計など）を実行する
     */
    public function onAfterDelete(SiteMap $siteMap, ?int $userId = null): void;
}
