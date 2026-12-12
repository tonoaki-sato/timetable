<?php

namespace App\Http\Requests;

use App\Models\BoothFacilityMaster;

class StoreBoothFacilityMasterRequest extends AbstractBoothFacilityMasterRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BoothFacilityMaster::class) ?? false;
    }

    protected function ignoreMasterId(): ?int
    {
        return null;
    }
}
