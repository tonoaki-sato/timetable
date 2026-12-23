<?php

namespace App\Actions\Schedule;

use App\Services\PdfService;
use App\Services\ScheduleService;
use Illuminate\Http\Response;

/**
 * 年間スケジュール一覧 A4横PDFダウンロードを実行するアクション
 */
class DownloadSchedulesPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected ScheduleService $scheduleService
    ) {}

    /**
     * 年間スケジュール一覧PDFダウンロードを実行
     */
    public function execute(
        mixed $category = null,
        ?string $status = null,
        ?string $search = null,
        ?int $staffId = null,
        ?string $tab = 'upcoming',
        ?int $year = null,
    ): Response {
        $viewData = $this->buildViewData(
            category: $category,
            status: $status,
            search: $search,
            staffId: $staffId,
            tab: $tab,
            year: $year,
        );

        $yearSegment = $year !== null ? $year.'_' : '';
        $filename = 'schedules_'.$yearSegment.now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.schedules',
            $viewData,
            $filename,
            'landscape'
        );
    }

    /**
     * PDF表示用データを構築
     *
     * @return array<string, mixed>
     */
    public function buildViewData(
        mixed $category = null,
        ?string $status = null,
        ?string $search = null,
        ?int $staffId = null,
        ?string $tab = 'upcoming',
        ?int $year = null,
    ): array {
        return $this->scheduleService->getPdfViewData(
            category: $category,
            status: $status,
            search: $search,
            staffId: $staffId,
            tab: $tab,
            year: $year,
        );
    }
}
