<?php

namespace App\Actions\Logistics;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperatorType;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Services\LogisticsOperationService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DownloadLogisticsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected LogisticsOperationService $logisticsService,
    ) {}

    /**
     * A4縦 搬入出指示書兼現場チェックリストPDFダウンロードを実行
     */
    public function execute(Request $request, FestivalEdition $edition): Response
    {
        $viewData = $this->buildViewData($request, $edition);
        $filename = 'logistics_operations_'.now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.logistics_operations',
            $viewData,
            $filename,
            'portrait'
        );
    }

    /**
     * DomPDF インスタンスをレンダリングして返却（余白検証テスト等向け）
     */
    public function renderDompdf(Request $request, FestivalEdition $edition): Dompdf
    {
        $viewData = $this->buildViewData($request, $edition);

        return $this->pdfService->renderDompdf(
            'pdf.logistics_operations',
            $viewData,
            'portrait'
        );
    }

    /**
     * PDF出力用ビューデータを構築
     *
     * @return array<string, mixed>
     */
    public function buildViewData(Request $request, FestivalEdition $edition): array
    {
        $filters = [
            'phase' => $request->query('phase'),
            'section_id' => $request->query('section_id'),
            'operator_type' => $request->query('operator_type'),
            'witness_only' => $request->boolean('witness_only'),
        ];

        $operations = $this->logisticsService->getFilteredOperationsForPrint($edition, $filters);

        $filterTags = [];
        if (! empty($filters['phase']) && $filters['phase'] !== 'all') {
            $phaseEnum = LogisticsDayPhase::tryFrom((string) $filters['phase']);
            if ($phaseEnum !== null) {
                $filterTags[] = 'フェーズ: '.$phaseEnum->shortLabel();
            }
        }
        if (! empty($filters['section_id']) && is_numeric($filters['section_id'])) {
            $section = Section::find((int) $filters['section_id']);
            if ($section !== null) {
                $filterTags[] = '担当班: '.$section->name;
            }
        }
        if (! empty($filters['operator_type']) && $filters['operator_type'] !== 'all') {
            $opEnum = LogisticsOperatorType::tryFrom((string) $filters['operator_type']);
            if ($opEnum !== null) {
                $filterTags[] = '主体: '.$opEnum->shortLabel();
            }
        }
        if ($filters['witness_only']) {
            $filterTags[] = '立会必須のみ';
        }

        return [
            'edition' => $edition,
            'operations' => $operations,
            'filterTags' => $filterTags,
            'editionDates' => $this->logisticsService->resolveEditionDates($edition),
        ];
    }
}
