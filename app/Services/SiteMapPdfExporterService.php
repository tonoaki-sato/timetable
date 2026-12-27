<?php

namespace App\Services;

use App\Enums\SiteMapType;
use App\Models\SiteMap;
use App\Services\SiteMap\SiteMapTypeRegistry;
use App\Services\SiteMapPdf\BaseMapVectorRenderer;
use Dompdf\Adapter\CPDF;
use Dompdf\Dompdf;

class SiteMapPdfExporterService
{
    private const string SHOPPING_STREET_SVG_PATH = 'maps/shopping_street_base_map_260813.svg';

    public function __construct(
        protected BaseMapVectorRenderer $baseMapRenderer,
        protected SiteMapTypeRegistry $typeRegistry,
    ) {}

    /**
     * 日本語フォントの実体ファイルパスを探索して取得
     */
    public function getJapaneseFontPath(): string
    {
        $candidates = [
            resource_path('fonts/DroidSansFallbackFull.ttf'),
            storage_path('fonts/DroidSansFallbackFull.ttf'),
            '/usr/share/fonts/google-droid-sans-fonts/DroidSansFallbackFull.ttf',
            '/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc',
            '/usr/share/fonts/truetype/fonts-japanese-gothic.ttf',
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return resource_path('fonts/DroidSansFallbackFull.ttf');
    }

    /**
     * 統合白地図図面からオンデマンドで A3 ベクターPDFバイナリを生成する
     *
     * @param  array<string, mixed>  $options
     */
    public function exportA3VectorPdf(SiteMap $siteMap, array $options = []): string
    {
        $siteMap->loadMissing(['festivalEdition', 'siteBaseMap']);
        $siteBaseMap = $siteMap->siteBaseMap;

        $fontPath = $this->getJapaneseFontPath();
        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0755, true);
        }

        $dompdf = new Dompdf;
        $domOptions = $dompdf->getOptions();
        $domOptions->setFontDir($fontDir);
        $domOptions->setFontCache($fontDir);
        $domOptions->setChroot(base_path());
        $domOptions->setIsJavascriptEnabled(false);
        $domOptions->setIsRemoteEnabled(true);

        $existingFont = $dompdf->getFontMetrics()->getFont('japanesefont', 'normal');
        if (! $existingFont) {
            $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
                .'@font-face { font-family: "japanesefont"; src: url("file://'.$fontPath.'") format("truetype"); }'
                .'@page { margin: 0; } body { font-family: "japanesefont"; margin: 0; padding: 0; }'
                .'</style></head><body>&nbsp;</body></html>';
        } else {
            $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>@page { margin: 0; }</style></head><body style="margin:0;padding:0;"></body></html>';
        }

        $paperDims = $siteBaseMap->getViewboxDimensions();

        $dompdf->loadHtml($html);
        $dompdf->setPaper([0, 0, $paperDims['width'], $paperDims['height']], 'portrait');
        $dompdf->render();

        /** @var CPDF $canvas */
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('japanesefont', 'normal');
        if (! $font) {
            $font = $fontPath;
        }
        $fallbackFont = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal') ?: null;
        $fallbackBoldFont = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'bold') ?: $fallbackFont;

        $mapType = $siteMap->mapTypeEnum();
        $this->baseMapRenderer->drawSvgBaseMap($canvas, $siteBaseMap, $font, $fallbackFont, $fallbackBoldFont);

        if ($mapType === SiteMapType::BoothFacility && $siteBaseMap->svg_path === self::SHOPPING_STREET_SVG_PATH) {
            $placementsForLegend = $siteMap->placements()->with('boothFacilityMaster')->get();
            $this->baseMapRenderer->drawWaterSupplyLegendCount($canvas, $font, $placementsForLegend);
        }

        $handler = $this->typeRegistry->resolve($mapType);
        $handler->renderPdfLayer($canvas, $font, $siteMap, $options);

        return (string) $dompdf->output();
    }
}
