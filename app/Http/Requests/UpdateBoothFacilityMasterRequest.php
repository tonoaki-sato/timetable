<?php

namespace App\Http\Requests;

use App\Models\BoothFacilityMaster;

class UpdateBoothFacilityMasterRequest extends AbstractBoothFacilityMasterRequest
{
    public function authorize(): bool
    {
        $master = $this->route('boothFacilityMaster');

        return $master instanceof BoothFacilityMaster
            ? ($this->user()?->can('update', $master) ?? false)
            : ($this->user()?->can('update', BoothFacilityMaster::class) ?? false);
    }

    protected function ignoreMasterId(): ?int
    {
        $master = $this->route('boothFacilityMaster');

        return $master instanceof BoothFacilityMaster ? (int) $master->id : null;
    }

    protected function resolveFestivalEditionId(): ?int
    {
        $master = $this->route('boothFacilityMaster');

        return $master instanceof BoothFacilityMaster ? (int) $master->festival_edition_id : null;
    }
}
