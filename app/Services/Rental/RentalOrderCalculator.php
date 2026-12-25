<?php

namespace App\Services\Rental;

use App\DTOs\RentalOrderTotalsDTO;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;

class RentalOrderCalculator
{
    /**
     * 発注プランの税抜小計・消費税（円未満切り捨て）・税込合計を算出
     */
    public function calculateTotals(?RentalOrder $order): RentalOrderTotalsDTO
    {
        $lines = $order?->lines ?? collect();

        $equipmentLines = $lines->filter(static fn (RentalOrderLine $line): bool => $line->isEquipment());
        $expenseLines = $lines->filter(static fn (RentalOrderLine $line): bool => ! $line->isEquipment());

        $equipmentSubtotal = (int) $equipmentLines->sum(static fn (RentalOrderLine $line): int => $line->subtotal);
        $expenseSubtotal = (int) $expenseLines->sum(static fn (RentalOrderLine $line): int => $line->subtotal);
        $subtotalExclTax = max(0, $equipmentSubtotal + $expenseSubtotal);

        $taxRate = $order !== null ? (float) $order->tax_rate : 10.0;
        $taxAmount = (int) floor($subtotalExclTax * ($taxRate / 100));
        $totalInclTax = $subtotalExclTax + $taxAmount;

        $orderedEquipmentItemCount = $equipmentLines
            ->filter(static fn (RentalOrderLine $line): bool => (int) $line->quantity > 0)
            ->count();
        $totalEquipmentQuantity = (int) $equipmentLines->sum(static fn (RentalOrderLine $line): int => (int) $line->quantity);

        return new RentalOrderTotalsDTO(
            equipmentSubtotal: $equipmentSubtotal,
            expenseSubtotal: $expenseSubtotal,
            subtotalExclTax: $subtotalExclTax,
            taxRate: $taxRate,
            taxAmount: $taxAmount,
            totalInclTax: $totalInclTax,
            orderedEquipmentItemCount: $orderedEquipmentItemCount,
            totalEquipmentQuantity: $totalEquipmentQuantity,
            expenseLineCount: $expenseLines->count(),
        );
    }
}
