<?php

namespace App\Actions\Staff;

use App\Models\Staff;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Services\PdfService;
use App\Services\QRCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class DownloadStaffCardsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected QRCodeService $qrCodeService,
        protected StaffRepositoryInterface $staffRepository
    ) {}

    /**
     * スタッフ名札カード一括PDFダウンロードを実行
     */
    public function execute(Request $request): Response
    {
        $ids = $this->extractIdsFromRequest($request);
        $festivalEditionId = $this->extractFestivalEditionIdFromRequest($request);

        return $this->executeForCriteria($ids, $festivalEditionId);
    }

    /**
     * IDリスト・開催回次条件に基づいてスタッフ名札カード一括PDFダウンロードを実行
     *
     * @param  array<int, int>|null  $ids
     */
    public function executeForCriteria(?array $ids = null, ?int $festivalEditionId = null): Response
    {
        $staffList = $this->staffRepository->getActiveByIds($ids, $festivalEditionId);
        $cards = $this->buildCardsData($staffList, 100, includeSvg: false, includePng: true);

        $editionSegment = $festivalEditionId !== null ? "edition{$festivalEditionId}_" : '';
        $filename = "staff_cards_{$editionSegment}".now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.staff_cards',
            [
                'cards' => $cards,
                'title' => 'スタッフ名札カード ('.$cards->count().'名)',
            ],
            $filename,
            'portrait'
        );
    }

    /**
     * 単一スタッフの名札カードPDFダウンロードを実行
     */
    public function executeForSingle(Staff $staff): Response
    {
        $cards = $this->buildCardsData(collect([$staff]), 120, includeSvg: false, includePng: true);

        $sanitizedName = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $staff->name);
        $filename = "staff_card_{$sanitizedName}_".now()->format('Ymd').'.pdf';

        return $this->pdfService->download(
            'pdf.staff_cards',
            [
                'cards' => $cards,
                'title' => "{$staff->name} 名札カード",
            ],
            $filename,
            'portrait'
        );
    }

    /**
     * リクエスト条件（ids / festival_edition_id指定可）に基づいてQRコード付きカードコレクションを構築
     *
     * @return Collection<int, array{staff: Staff, shift_url: string, qr_svg: string, qr_data_uri: string}>
     */
    public function buildCardsForRequest(Request $request, bool $includeSvg = true, bool $includePng = true): Collection
    {
        $ids = $this->extractIdsFromRequest($request);
        $festivalEditionId = $this->extractFestivalEditionIdFromRequest($request);
        $staffList = $this->staffRepository->getActiveByIds($ids, $festivalEditionId);

        return $this->buildCardsData($staffList, 100, $includeSvg, $includePng);
    }

    /**
     * @return array<int, int>|null
     */
    private function extractIdsFromRequest(Request $request): ?array
    {
        if ($request->has('ids') && is_array($request->input('ids'))) {
            $filtered = array_filter(array_map('intval', $request->input('ids')));
            if (! empty($filtered)) {
                return array_values($filtered);
            }
        }

        return null;
    }

    private function extractFestivalEditionIdFromRequest(Request $request): ?int
    {
        if ($request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))) {
            $parsed = (int) $request->input('festival_edition_id');

            return $parsed > 0 ? $parsed : null;
        }

        return null;
    }

    /**
     * スタッフ一覧からQRコード付きカードコレクションを構築
     *
     * @param  Collection<int, Staff>  $staffList
     * @return Collection<int, array{staff: Staff, shift_url: string, qr_svg: string, qr_data_uri: string}>
     */
    public function buildCardsData(
        Collection $staffList,
        int $qrSize = 100,
        bool $includeSvg = true,
        bool $includePng = true
    ): Collection {
        return $staffList->map(function (Staff $staff) use ($qrSize, $includeSvg, $includePng): array {
            $shiftUrl = route('staff.myshift', ['token' => $staff->access_token]);
            $qrSvg = $includeSvg ? $this->qrCodeService->generateSvg($shiftUrl, $qrSize) : '';
            $qrDataUri = $includePng ? $this->qrCodeService->generatePngDataUri($shiftUrl, $qrSize * 2) : '';

            return [
                'staff' => $staff,
                'shift_url' => $shiftUrl,
                'qr_svg' => $qrSvg,
                'qr_data_uri' => $qrDataUri,
            ];
        });
    }
}
