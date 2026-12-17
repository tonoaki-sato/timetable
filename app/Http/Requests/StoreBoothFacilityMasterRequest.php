<?php

namespace App\Http\Requests;

use App\Models\BoothFacilityMaster;
use Illuminate\Contracts\Validation\ValidationRule;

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

    protected function resolveFestivalEditionId(): ?int
    {
        $id = $this->integer('festival_edition_id');

        return $id > 0 ? $id : null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge([
            'festival_edition_id' => ['required', 'integer', 'exists:festival_editions,id'],
        ], parent::rules());
    }
}
