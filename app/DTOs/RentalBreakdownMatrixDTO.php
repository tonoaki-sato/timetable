<?php

namespace App\DTOs;

use App\Models\FestivalEdition;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use Illuminate\Support\Collection;

readonly class RentalBreakdownMatrixDTO
{
    /**
     * @param  list<array{
     *   id: int,
     *   key: string,
     *   sub_label: string,
     *   name: string,
     *   display_mode: string,
     *   aggregation_mode: string,
     *   show_summary_column: bool,
     *   column_keys: list<string>,
     *   detail_column_keys: list<string>,
     *   equipment_subtotal: int,
     *   total_incl_tax: int
     * }>  $groups
     * @param  list<RentalBreakdownColumnDTO>  $columns
     * @param  list<RentalBreakdownRowDTO>  $equipmentRows
     * @param  Collection<int, RentalOrderLine>  $laborExpenseLines
     * @param  Collection<int, RentalOrderLine>  $overheadLines
     * @param  Collection<int, RentalOrderLine>  $discountLines
     * @param  list<RentalBreakdownRowDTO>  $discrepancyRows
     * @param  list<array{
     *   id: int,
     *   name: string,
     *   area_name: string,
     *   category_label: string,
     *   rental_qty_sum: int
     * }>  $unassignedMasters
     */
    public function __construct(
        public FestivalEdition $edition,
        public ?RentalOrder $order,
        public string $vendorName,
        public RentalOrderTotalsDTO $totals,
        public array $groups,
        public array $columns,
        public array $equipmentRows,
        public Collection $laborExpenseLines,
        public Collection $overheadLines,
        public Collection $discountLines,
        public int $breakdownEquipmentSubtotal,
        public array $discrepancyRows,
        public array $unassignedMasters,
        public bool $hasConfiguredGroups,
        public bool $includeZeroColumns,
        public string $generatedAt,
    ) {}

    /**
     * @return list<RentalBreakdownColumnDTO>
     */
    public function detailColumns(): array
    {
        return array_values(array_filter(
            $this->columns,
            static fn (RentalBreakdownColumnDTO $col): bool => ! $col->isGroupSummary()
        ));
    }

    /**
     * @return list<RentalBreakdownRowDTO>
     */
    public function activeEquipmentRows(): array
    {
        return array_values(array_filter(
            $this->equipmentRows,
            static fn (RentalBreakdownRowDTO $row): bool => $row->hasAnyQuantity()
        ));
    }
}
