<?php

namespace Database\Factories;

use App\Enums\TaskType;
use App\Models\Task;
use App\Models\TaskGroup;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $today = Carbon::today()->toDateString();

        return [
            'task_group_id' => TaskGroup::factory(),
            'task_type' => TaskType::Spot->value,
            'title' => $this->faker->randomElement([
                'カラーコーン仮設置',
                'カラーコーン本設置',
                '給水ポリタンク設置',
                'ごみ箱配置・確認',
                '会場定期巡回',
                'ちょうちん掲揚',
                '受付・機材貸出',
                '撤去作業開始',
                '道路清掃',
            ]),
            'content' => $this->faker->optional()->sentence(),
            'location' => $this->faker->optional()->randomElement(['本部前', '税務署前駐車場', '本陣', '北川駐車場', 'Aエリア']),
            'start_at' => "{$today} 09:00:00",
            'end_at' => "{$today} 10:00:00",
            'is_critical' => false,
        ];
    }

    /**
     * 指定タスクグループに所属させる
     */
    public function forGroup(TaskGroup $group): static
    {
        return $this->state(fn (): array => [
            'task_group_id' => $group->id,
        ]);
    }

    /**
     * 指定日・時刻で作成
     */
    public function forDate(Carbon|string $date, string $startTime = '09:00', string $endTime = '10:00'): static
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);
        $startNormalized = strlen($startTime) === 5 ? $startTime.':00' : $startTime;
        $endNormalized = strlen($endTime) === 5 ? $endTime.':00' : $endTime;

        return $this->state(fn (): array => [
            'start_at' => "{$dateStr} {$startNormalized}",
            'end_at' => "{$dateStr} {$endNormalized}",
        ]);
    }

    /**
     * 定常タスク状態
     */
    public function routine(): static
    {
        return $this->state(fn (): array => [
            'task_type' => TaskType::Routine->value,
        ]);
    }

    /**
     * 最優先タスク状態
     */
    public function critical(): static
    {
        return $this->state(fn (): array => [
            'is_critical' => true,
        ]);
    }
}
