<?php

namespace Database\Factories;

use App\Enums\Goza\GozaVendorRelationType;
use App\Models\Vendor;
use App\Models\VendorRelation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorRelation>
 */
class VendorRelationFactory extends Factory
{
    protected $model = VendorRelation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'related_vendor_id' => Vendor::factory(),
            'relation_type' => GozaVendorRelationType::Avoid->value,
            'reason' => '配置分離が必要',
        ];
    }
}
