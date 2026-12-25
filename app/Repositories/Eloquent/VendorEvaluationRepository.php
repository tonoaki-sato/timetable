<?php

namespace App\Repositories\Eloquent;

use App\Models\VendorEvaluation;
use App\Repositories\Contracts\VendorEvaluationRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class VendorEvaluationRepository implements VendorEvaluationRepositoryInterface
{
    #[Override]
    public function getForEditionKeyedByVendor(int $festivalEditionId): Collection
    {
        return VendorEvaluation::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->get()
            ->keyBy('vendor_id');
    }

    #[Override]
    public function upsertForEdition(int $vendorId, int $festivalEditionId, array $attributes): VendorEvaluation
    {
        return VendorEvaluation::updateOrCreate(
            [
                'vendor_id' => $vendorId,
                'festival_edition_id' => $festivalEditionId,
            ],
            $attributes
        )->load('festivalEdition');
    }

    #[Override]
    public function delete(VendorEvaluation $evaluation): bool
    {
        return (bool) $evaluation->delete();
    }
}
