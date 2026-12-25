<?php

namespace Database\Factories;

use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaApplicationHygieneProfile;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GozaApplication>
 */
class GozaApplicationFactory extends Factory
{
    protected $model = GozaApplication::class;

    public function withHygieneProfile(array $attributes = []): static
    {
        return $this->afterCreating(function (GozaApplication $application) use ($attributes): void {
            $application->hygieneProfile()->updateOrCreate(
                ['goza_application_id' => $application->id],
                array_merge(GozaApplicationHygieneProfile::factory()->raw(['goza_application_id' => $application->id]), $attributes)
            );
        });
    }

    public function configure(): static
    {
        return $this->afterCreating(function (GozaApplication $application): void {
            if (! $application->hygieneProfile()->exists()) {
                GozaApplicationHygieneProfile::factory()->create([
                    'goza_application_id' => $application->id,
                ]);
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'vendor_id' => Vendor::factory(),
            'application_code' => 'GZ-'.fake()->unique()->numerify('######'),
            'source' => GozaApplicationSource::Manual->value,
            'external_csv_id' => null,
            'member_type' => GozaMemberType::General->value,
            'proxy_name' => null,
            'expected_staff_count' => 2,
            'participant_list_submitted' => true,
            'participant_names' => 'テスト参加者',
            'recommender_name' => null,
            'items_summary' => '物販テスト品目',
            'item_details' => null,
            'agreed_rules' => true,
            'total_booth_units' => 1.0,
            'booth_fee_subtotal' => 5000,
            'rental_fee_subtotal' => 0,
            'fee_adjustment' => 0,
            'adjustment_reason' => null,
            'total_fee' => 5000,
            'priority_rank' => 3,
            'status' => GozaApplicationStatus::Received->value,
            'is_confirmed' => false,
            'notification_status' => GozaNotificationStatus::Pending->value,
            'notified_at' => null,
            'consultation_memo' => null,
            'applied_at' => now(),
        ];
    }
}
