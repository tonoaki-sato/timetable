<?php

namespace Tests\Unit\Services;

use App\Enums\SectionStaffRole;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Repositories\Eloquent\StaffRepository;
use App\Services\Staff\LeaderConsoleDataBuilder;
use App\Services\StaffShiftViewService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\MockObject\Stub;
use Tests\TestCase;

class StaffShiftViewServiceTest extends TestCase
{
    use RefreshDatabase;

    private StaffShiftViewService $service;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var StaffRepositoryInterface&Stub $staffRepository */
        $staffRepository = $this->createStub(StaffRepositoryInterface::class);
        $this->app->instance(StaffRepositoryInterface::class, $staffRepository);
        $this->service = app(StaffShiftViewService::class);
    }

    public function test_resolve_now_and_next_tasks_identifies_current_and_next_for_today(): void
    {
        $now = Carbon::create(2026, 10, 11, 11, 15, 0, 'Asia/Tokyo');

        $pastTask = $this->makeTask('2026-10-11 09:00:00', '2026-10-11 10:00:00', '朝礼');
        $currentTask = $this->makeTask('2026-10-11 11:00:00', '2026-10-11 12:00:00', '巡回');
        $nextTask = $this->makeTask('2026-10-11 13:00:00', '2026-10-11 14:00:00', '片付け');
        $laterTask = $this->makeTask('2026-10-11 15:00:00', '2026-10-11 16:00:00', '報告');

        $resolved = $this->service->resolveNowAndNextTasks(
            [$pastTask, $currentTask, $nextTask, $laterTask],
            $now
        );

        $this->assertSame($currentTask, $resolved['current_task']);
        $this->assertSame($nextTask, $resolved['next_task']);
    }

    public function test_resolve_now_and_next_tasks_falls_back_to_first_future_day_task_when_none_today(): void
    {
        $now = Carbon::create(2026, 10, 10, 15, 0, 0, 'Asia/Tokyo');

        $incompleteTask = new Task(['title' => '日時未設定']);
        $firstFutureTask = $this->makeTask('2026-10-11 09:00:00', '2026-10-11 10:00:00', '初日搬入');
        $secondFutureTask = $this->makeTask('2026-10-12 09:00:00', '2026-10-12 10:00:00', '二日目設営');

        $resolved = $this->service->resolveNowAndNextTasks(
            [$incompleteTask, $firstFutureTask, $secondFutureTask],
            $now
        );

        $this->assertNull($resolved['current_task']);
        $this->assertSame($firstFutureTask, $resolved['next_task']);
    }

    public function test_get_my_shift_view_data_populates_tasks_by_section_id_and_context_attributes(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 11, 8, 0, 0, 'Asia/Tokyo'));

        try {
            $staff = Staff::factory()->create();
            $edition = FestivalEdition::factory()->create(['year' => 2026]);
            $section = Section::factory()->create(['name' => '誘導班']);
            $timetable = Timetable::factory()->create([
                'festival_edition_id' => $edition->id,
                'target_date' => '2026-10-11',
            ]);
            $eSection = EditionSection::factory()->create([
                'festival_edition_id' => $edition->id,
                'section_id' => $section->id,
            ]);
            $eSection->staffAssignments()->create([
                'staff_id' => $staff->id,
                'role' => SectionStaffRole::Leader->value,
            ]);
            $group = TaskGroup::factory()->create(['section_id' => $section->id]);
            $task = Task::factory()->create([
                'task_group_id' => $group->id,
                'title' => '朝礼・配置確認',
                'start_at' => '2026-10-11 08:30:00',
                'end_at' => '2026-10-11 09:00:00',
            ]);

            $realService = new StaffShiftViewService(
                app(StaffRepository::class),
                app(TaskRepositoryInterface::class),
                app(EditionSectionRepositoryInterface::class),
                app(TimetableRepositoryInterface::class),
                app(FestivalEditionRepositoryInterface::class),
                app(LeaderConsoleDataBuilder::class),
            );

            $dto = $realService->getMyShiftViewData($staff, (string) $timetable->id);

            $this->assertArrayHasKey($section->id, $dto->tasksBySectionId);
            $this->assertSame([$task->id], $dto->tasksBySectionId[$section->id]->pluck('id')->all());
            $this->assertCount(1, $dto->tasks);

            $resolvedTask = $dto->tasks->first();
            $this->assertSame($timetable->id, $resolvedTask?->getAttribute('context_timetable_id'));
            $this->assertSame($eSection->id, $resolvedTask?->getAttribute('context_edition_section')?->id);
            $this->assertSame($timetable->id, $resolvedTask?->getAttribute('context_timetable')?->id);
        } finally {
            Carbon::setTestNow();
        }
    }

    private function makeTask(string $startAt, string $endAt, string $title): Task
    {
        return new Task([
            'title' => $title,
            'start_at' => $startAt,
            'end_at' => $endAt,
        ]);
    }
}
