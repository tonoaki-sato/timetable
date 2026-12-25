<?php

namespace Database\Factories;

use App\Enums\Goza\GozaMemberType;
use App\Enums\Vendor\VendorContactMethod;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    protected $model = Vendor::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().'商店',
            'name_kana' => 'ショウテン',
            'member_type' => GozaMemberType::General->value,
            'is_roadside' => false,
            'roadside_landmark' => null,
            'contact_person' => fake()->name(),
            'contact' => '045-'.fake()->numerify('###-####'),
            'email' => fake()->safeEmail(),
            'contact_method' => VendorContactMethod::Email->value,
            'address' => '横浜市保土ケ谷区岩井町'.fake()->buildingNumber(),
            'is_watchlisted' => false,
            'notes' => null,
        ];
    }

    public function member(): static
    {
        return $this->state(fn () => [
            'member_type' => GozaMemberType::Member->value,
        ]);
    }

    public function roadside(string $landmark = '保土ケ谷駅前'): static
    {
        return $this->state(fn () => [
            'is_roadside' => true,
            'roadside_landmark' => $landmark,
        ]);
    }

    public function watchlisted(): static
    {
        return $this->state(fn () => [
            'is_watchlisted' => true,
        ]);
    }
}
