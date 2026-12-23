<?php

namespace Database\Factories;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperationType;
use App\Enums\LogisticsOperatorType;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LogisticsOperation;
use App\Models\Section;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LogisticsOperation>
 */
class LogisticsOperationFactory extends Factory
{
    protected $model = LogisticsOperation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'day_phase' => LogisticsDayPhase::PreDay->value,
            'operation_type' => LogisticsOperationType::Move->value,
            'title' => fake()->randomElement([
                '番所地下倉庫 一括倉庫出し',
                'レンタル機材 業者納品受取・検品立会',
                '貸切駐車場へ中継待機移動',
                '1日目朝 資材展開',
                '1日目終了 夜間保管移動',
                '2日目終了 倉庫格納完了',
            ]),
            'target_date' => '2026-10-10',
            'start_time' => '13:00',
            'end_time' => '14:00',
            'from_location_id' => Location::factory(),
            'from_location' => '番所地下倉庫',
            'to_location_id' => Location::factory(),
            'to_location' => '税務署前駐車場',
            'operator_type' => LogisticsOperatorType::Committee->value,
            'section_id' => null,
            'witness_required' => false,
            'witness_staff_id' => null,
            'status' => LogisticsOperationStatus::Planned->value,
            'source_key' => null,
            'notes' => fake()->optional()->sentence(),
            'display_order' => 10,
            'created_by' => User::factory(),
        ];
    }

    /**
     * 立会必須
     */
    public function withWitness(): static
    {
        return $this->state(fn (array $attributes): array => [
            'witness_required' => true,
            'witness_staff_id' => Staff::factory(),
        ]);
    }

    /**
     * 担当班紐づけ
     */
    public function forSection(?Section $section = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'section_id' => $section?->id ?? Section::factory(),
        ]);
    }

    /**
     * イベント会社作業
     */
    public function eventCompany(): static
    {
        return $this->state(fn (array $attributes): array => [
            'operator_type' => LogisticsOperatorType::EventCompany->value,
            'operation_type' => LogisticsOperationType::VendorFull->value,
            'witness_required' => false,
        ]);
    }

    /**
     * 完了状態
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LogisticsOperationStatus::Completed->value,
        ]);
    }

    /**
     * 中止状態
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LogisticsOperationStatus::Cancelled->value,
        ]);
    }
}
