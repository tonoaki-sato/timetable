<?php

namespace App\Services\Rental;

use App\DTOs\RentalOrderTotalsDTO;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;

class RentalOrderCalculator
{
    /**
     * 算定ベース額と料率（%）から定率経費金額を算出（円未満切り捨て・整数演算）
     */
    public static function calculateOverheadAmount(int $baseAmount, float $rate): int
    {
        if ($baseAmount <= 0 || $rate <= 0.0) {
            return 0;
        }

        $rateBasisPoints = (int) round($rate * 100);
        if ($rateBasisPoints <= 0) {
            return 0;
        }

        return intdiv($baseAmount * $rateBasisPoints, 10000);
    }

    /**
     * 発注プランの税抜小計・定率経費・消費税（円未満切り捨て）・税込合計を算出
     */
    public function calculateTotals(?RentalOrder $order): RentalOrderTotalsDTO
    {
        $lines = $order?->lines ?? collect();

        $equipmentLines = $lines->filter(static fn (RentalOrderLine $line): bool => $line->isEquipment());
        $laborExpenseLines = $lines->filter(static fn (RentalOrderLine $line): bool => $line->isExpense());
        $overheadLines = $lines->filter(static fn (RentalOrderLine $line): bool => $line->isOverhead());
        $discountLines = $lines->filter(static fn (RentalOrderLine $line): bool => $line->isDiscount());

        $equipmentSubtotal = (int) $equipmentLines->sum(static fn (RentalOrderLine $line): int => $line->subtotal);
        $laborExpenseSubtotal = (int) $laborExpenseLines->sum(static fn (RentalOrderLine $line): int => $line->subtotal);
        $overheadBaseSubtotal = $equipmentSubtotal + $laborExpenseSubtotal;

        $overheadAmountsByLineId = [];
        $overheadSubtotal = 0;
        foreach ($overheadLines as $overheadLine) {
            $amount = self::calculateOverheadAmount($overheadBaseSubtotal, (float) ($overheadLine->rate ?? 0.0));
            $overheadAmountsByLineId[(int) $overheadLine->id] = $amount;
            $overheadSubtotal += $amount;
        }

        $discountSubtotal = (int) $discountLines->sum(static fn (RentalOrderLine $line): int => $line->subtotal);
        $subtotalExclTax = max(0, $equipmentSubtotal + $laborExpenseSubtotal + $overheadSubtotal + $discountSubtotal);

        $taxRate = $order !== null ? (float) $order->tax_rate : 10.0;
        $taxRateTenths = (int) round($taxRate * 10);
        $taxAmount = ($subtotalExclTax <= 0 || $taxRateTenths <= 0)
            ? 0
            : intdiv($subtotalExclTax * $taxRateTenths, 1000);
        $totalInclTax = $subtotalExclTax + $taxAmount;

        $orderedEquipmentItemCount = $equipmentLines
            ->filter(static fn (RentalOrderLine $line): bool => (int) $line->quantity > 0)
            ->count();
        $totalEquipmentQuantity = (int) $equipmentLines->sum(static fn (RentalOrderLine $line): int => (int) $line->quantity);

        $laborExpenseLineCount = $laborExpenseLines->count();
        $overheadLineCount = $overheadLines->count();
        $discountLineCount = $discountLines->count();

        return new RentalOrderTotalsDTO(
            equipmentSubtotal: $equipmentSubtotal,
            laborExpenseSubtotal: $laborExpenseSubtotal,
            overheadBaseSubtotal: $overheadBaseSubtotal,
            overheadSubtotal: $overheadSubtotal,
            discountSubtotal: $discountSubtotal,
            subtotalExclTax: $subtotalExclTax,
            taxRate: $taxRate,
            taxAmount: $taxAmount,
            totalInclTax: $totalInclTax,
            orderedEquipmentItemCount: $orderedEquipmentItemCount,
            totalEquipmentQuantity: $totalEquipmentQuantity,
            laborExpenseLineCount: $laborExpenseLineCount,
            overheadLineCount: $overheadLineCount,
            discountLineCount: $discountLineCount,
            nonEquipmentLineCount: $laborExpenseLineCount + $overheadLineCount + $discountLineCount,
            overheadAmountsByLineId: $overheadAmountsByLineId,
        );
    }
}
