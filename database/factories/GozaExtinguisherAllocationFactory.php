<?php

namespace Database\Factories;

use App\Enums\Goza\GozaExtinguisherAllocationType;
use App\Enums\Goza\GozaExtinguisherStatus;
use App\Models\GozaExtinguisherAllocation;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaExtinguisherAllocation>
 */
class GozaExtinguisherAllocationFactory extends Factory
{
    protected $model = GozaExtinguisherAllocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'timetable_id' => Timetable::factory(),
            'extinguisher_code' => 'EX-'.fake()->unique()->numerify('##'),
            'allocation_type' => GozaExtinguisherAllocationType::Single->value,
            'distribution_status' => GozaExtinguisherStatus::Planned->value,
            'distributed_at' => null,
            'collected_at' => null,
            'notes' => null,
        ];
    }
}
