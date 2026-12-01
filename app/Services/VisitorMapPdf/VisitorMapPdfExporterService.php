<?php

namespace App\Services\VisitorMapPdf;

use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\VisitorMap;
use App\Services\SiteMapPdfExporterService;
use App\Services\VisitorMap\VisitorMapPrintLayoutCalculator;
use Dompdf\Adapter\CPDF;
use Dompdf\Dompdf;

class VisitorMapPdfExporterService
{
    public function __construct(
        protected SiteMapPdfExporterService $siteMapPdfExporter,
        protected VisitorMapPrintLayoutCalculator $layoutCalculator,
        protected VisitorMapVectorRenderer $vectorRenderer,
        protected VisitorMapCardRenderer $cardRenderer,
        protected VisitorMapLegendRenderer $legendRenderer,
    ) {}

    /**
     * DomPDF インスタンスを構築して全ページベクター描画を完了した状態で返す
     */
    public function buildDompdf(VisitorMap $visitorMap): Dompdf
    {
        $layout = $this->layoutCalculator->calculate($visitorMap);
        $fontPath = $this->siteMapPdfExporter->getJapaneseFontPath();
        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0777, true);
        }

        $dompdf = new Dompdf;
        $options = $dompdf->getOptions();
        $options->setFontDir($fontDir);
        $options->setFontCache($fontDir);
        $options->setChroot(base_path());
        $options->setIsRemoteEnabled(true);

        $existingFont = $dompdf->getFontMetrics()->getFont('japanesefont', 'normal');
        if (! $existingFont) {
            $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
                .'@font-face { font-family: "japanesefont"; src: url("file://'.$fontPath.'") format("truetype"); }'
                .'@page { margin: 8mm; } body { font-family: "japanesefont"; margin: 0; padding: 0; }'
                .'</style></head><body>&nbsp;</body></html>';
        } else {
            $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>@page { margin: 8mm; } body { margin: 0; padding: 0; }</style></head><body>&nbsp;</body></html>';
        }

        $dompdf->loadHtml($html);
        $dompdf->setPaper([0, 0, $layout->pageWidthPt, $layout->pageHeightPt], 'portrait');
        $dompdf->render();

        if (! $existingFont) {
            foreach (glob($fontDir.'/*') ?: [] as $file) {
                if (is_file($file)) {
                    @chmod($file, 0666);
                }
            }
        }

        /** @var CPDF $canvas */
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('japanesefont', 'normal');
        if (! $font) {
            $font = $fontPath;
        }
        $fallbackFont = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal') ?: null;
        $fallbackBoldFont = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'bold') ?: $fallbackFont;

        foreach ($layout->pages as $pageIdx => $pageData) {
            if ($pageIdx > 0) {
                $canvas->new_page();
            }

            $this->legendRenderer->renderPageChrome(
                canvas: $canvas,
                font: $font,
                visitorMap: $visitorMap,
                pageData: $pageData,
                marginPt: $layout->marginPt,
                pageW: $layout->pageWidthPt,
                pageH: $layout->pageHeightPt,
                fallbackFont: $fallbackFont,
                fallbackBoldFont: $fallbackBoldFont,
            );

            $section = VisitorMapSection::from((string) ($pageData['section'] ?? 'north'));
            $isTwoSide = $layout->layoutTemplate === 'two_side_split';

            $pageSpots = $visitorMap->spots
                ->filter(function ($s) use ($isTwoSide, $section): bool {
                    if (! $isTwoSide) {
                        return true;
                    }

                    return ($s->map_section ?? VisitorMapSection::North) === $section;
                })
                ->sortBy('pin_number')
                ->values();

            $pageFacilities = $visitorMap->facilities
                ->filter(function ($f) use ($isTwoSide, $section): bool {
                    if (! $isTwoSide) {
                        return true;
                    }

                    return ($f->map_section ?? VisitorMapSection::North) === $section;
                })
                ->values();

            $mapRect = [
                'x' => $layout->marginPt + (float) $pageData['map_rect']['x'],
                'y' => $layout->marginPt + (float) $pageData['map_rect']['y'],
                'width' => (float) $pageData['map_rect']['width'],
                'height' => (float) $pageData['map_rect']['height'],
            ];

            $this->vectorRenderer->renderMapArea(
                canvas: $canvas,
                font: $font,
                visitorMap: $visitorMap,
                section: $section,
                mapRect: $mapRect,
                spots: $pageSpots,
                facilities: $pageFacilities,
                fallbackFont: $fallbackFont,
                fallbackBoldFont: $fallbackBoldFont,
            );

            $this->cardRenderer->renderCards(
                canvas: $canvas,
                font: $font,
                cards: $pageData['cards'],
                offsetX: $layout->marginPt,
                offsetY: $layout->marginPt,
                fallbackFont: $fallbackFont,
                fallbackBoldFont: $fallbackBoldFont,
            );
        }

        return $dompdf;
    }

    /**
     * 高精細ベクターPDFバイナリ文字列を生成
     */
    public function exportPdf(VisitorMap $visitorMap): string
    {
        return (string) $this->buildDompdf($visitorMap)->output();
    }
}
