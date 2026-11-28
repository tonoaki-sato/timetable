<?php

namespace App\Http\Resources;

use App\Models\TimetableTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin TimetableTask
 */
class TimetableTaskAssignModalResource extends JsonResource
{
    /**
     * @param  TimetableTask  $resource
     */
    public function __construct(mixed $resource, protected Collection $prioritizedStaff)
    {
        parent::__construct($resource);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $task = $this->resource;
        $leadId = $task->timetableLane?->lead_staff_id;

        return [
            'task' => [
                'id' => $task->id,
                'task_type' => $task->task_type_enum->value,
                'task_type_icon' => $task->presenter()->taskTypeIcon(),
                'task_type_short' => $task->presenter()->taskTypeShortLabel(),
                'title' => $task->title,
                'lane' => $task->timetableLane?->name ?? '',
                'start_time' => substr($task->start_time, 0, 5),
                'end_time' => substr($task->end_time, 0, 5),
                'location' => $task->location,
                'required_people_count' => $task->required_people_count,
                'required_people_label' => $task->presenter()->requiredPeopleLabel(),
                'assigned_count' => $task->assigned_count,
                'is_satisfied' => $task->is_satisfied,
                'shortage_count' => $task->shortage_count,
                'can_update' => $request->user()?->can('update', $task) ?? false,
            ],
            'assignments' => $task->assignments->map(function ($a) use ($leadId) {
                return [
                    'id' => $a->id,
                    'staff_id' => $a->staff_id,
                    'staff_name' => $a->staff?->name ?? '不明',
                    'staff_kana' => $a->staff?->kana ?? '',
                    'affiliation' => $a->staff?->affiliation ?? '',
                    'role_description' => $a->role_description ?: '一般担当',
                    'attendance_status' => $a->attendance_status,
                    'attendance_status_label' => $a->presenter()->attendanceStatusLabel(),
                    'is_lane_lead' => $leadId !== null && (int) $a->staff_id === (int) $leadId,
                ];
            })->values(),
            'candidate_staff' => $this->prioritizedStaff->map(function ($s) use ($task) {
                return (new StaffCandidateResource($s, $task))->toArray(request());
            })->values(),
        ];
    }
}
