<?php

namespace Database\Factories;

use App\Models\GozaPricingSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaPricingSetting>
 */
class GozaPricingSettingFactory extends Factory
{
    protected $model = GozaPricingSetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'setting_key' => 'setting_'.fake()->unique()->lexify('??????'),
            'label' => '追加ゴミ袋（45L）',
            'amount' => 100,
            'revised_at' => now()->toDateString(),
            'revision_note' => null,
        ];
    }
}
