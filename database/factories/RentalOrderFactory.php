<?php

namespace Database\Factories;

use App\Enums\RentalOrderStatus;
use App\Models\FestivalEdition;
use App\Models\RentalOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalOrder>
 */
class RentalOrderFactory extends Factory
{
    protected $model = RentalOrder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'vendor_name' => (string) config('festival.default_rental_vendor', ''),
            'status' => RentalOrderStatus::Draft->value,
            'tax_rate' => 10.0,
            'notes' => null,
            'updated_by' => User::factory(),
        ];
    }
}
