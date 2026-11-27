<?php

namespace App\Repositories\Eloquent;

use App\Models\VendorEvaluation;
use App\Repositories\Contracts\VendorEvaluationRepositoryInterface;
use Override;

class VendorEvaluationRepository implements VendorEvaluationRepositoryInterface
{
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
