<?php

namespace App\Actions\Rental;

use App\Enums\RentalOrderStatus;
use App\Models\FestivalEdition;
use App\Models\RentalOrderLine;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use App\Services\PdfService;
use App\Services\RentalOrderService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadRentalOrderPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected RentalOrderRepositoryInterface $rentalOrderRepository,
        protected RentalOrderService $rentalOrderService,
    ) {}

    public function execute(FestivalEdition $edition): Response
    {
        $filename = 'rental_order_'.$edition->year.'_'.now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.rental_order',
            $this->buildViewData($edition),
            $filename,
            'portrait'
        );
    }

    public function renderDompdf(FestivalEdition $edition): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.rental_order',
            $this->buildViewData($edition),
            'portrait'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition): array
    {
        $edition->loadMissing('timetables');
        $order = $this->rentalOrderRepository->findByEdition($edition);
        $totals = $this->rentalOrderService->calculateTotals($order);
        $lines = $order?->lines ?? collect();

        $equipmentLines = $lines->filter(
            static fn (RentalOrderLine $line): bool => $line->isEquipment() && (int) $line->quantity > 0
        )->values();
        $expenseLines = $lines->filter(
            static fn (RentalOrderLine $line): bool => ! $line->isEquipment()
        )->values();

        return [
            'edition' => $edition,
            'order' => $order,
            'vendorName' => ($order?->vendor_name !== null && $order->vendor_name !== '') ? $order->vendor_name : (string) config('festival.default_rental_vendor', ''),
            'statusLabel' => ($order?->status_enum ?? RentalOrderStatus::Draft)->label(),
            'equipmentLines' => $equipmentLines,
            'expenseLines' => $expenseLines,
            'totals' => $totals,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
