<?php

namespace App\Services\Staff;

use App\Models\EditionSection;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use App\Repositories\Contracts\StaffDayCheckinRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection as SupportCollection;

class LeaderConsoleDataBuilder
{
    public function __construct(
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected SectionRequestRepositoryInterface $sectionRequestRepository,
        protected SectionDispatchRepositoryInterface $dispatchRepository,
        protected StaffDayCheckinRepositoryInterface $checkinRepository,
    ) {}

    /**
     * 班長コンソール・当日受付状況マップを構築
     *
     * @param  SupportCollection<int, EditionSection>  $ledSections
     * @param  array<int, array<int, SupportCollection<int, Task>>>  $tasksByTimetableAndSection
     * @param  array<int, array<int, EditionSection>>  $editionSectionsByEditionAndSection
     * @param  array<int, array<int, list<EditionSection>>>  $childEditionSectionsByEditionAndParent
     * @return array{
     *     my_checkin: ?StaffDayCheckin,
     *     member_checkins_by_staff_id: array<int, StaffDayCheckin>,
     *     tasks_by_section_id: array<int, SupportCollection<int, Task>>,
     *     child_edition_sections_by_parent_section_id: array<int, SupportCollection<int, EditionSection>>,
     *     parent_edition_section_by_section_id: array<int, EditionSection>,
     *     incoming_dispatches_by_section_id: array<int, SupportCollection<int, SectionDispatch>>,
     *     requests_by_section_id: array<int, SupportCollection<int, SectionRequest>>,
     *     pending_leader_request_count: int
     * }
     */
    public function build(
        Staff $staff,
        ?Timetable $activeTimetable,
        ?Carbon $consoleDate,
        ?int $consoleEditionId,
        SupportCollection $ledSections,
        array $tasksByTimetableAndSection,
        array $editionSectionsByEditionAndSection,
        array $childEditionSectionsByEditionAndParent,
    ): array {
        $myCheckin = null;
        /** @var array<int, StaffDayCheckin> $memberCheckinsByStaffId */
        $memberCheckinsByStaffId = [];

        if ($consoleDate !== null && $consoleEditionId !== null) {
            $consoleDateStr = $consoleDate->toDateString();
            $consoleEdition = $this->editionRepository->findById($consoleEditionId);
            if ($consoleEdition !== null) {
                $checkins = $this->checkinRepository->getForEditionAndDate($consoleEdition, $consoleDateStr);
                foreach ($checkins as $checkin) {
                    $memberCheckinsByStaffId[(int) $checkin->staff_id] = $checkin;
                }
                $myCheckin = $memberCheckinsByStaffId[(int) $staff->id] ?? null;
            }
        }

        $tasksBySectionId = [];
        $childEditionSectionsByParentSectionId = [];
        $parentEditionSectionBySectionId = [];
        $incomingDispatchesBySectionId = [];
        $requestsBySectionId = [];

        if ($activeTimetable !== null) {
            foreach ($tasksByTimetableAndSection[$activeTimetable->id] ?? [] as $sectionId => $sectionTasks) {
                $tasksBySectionId[(int) $sectionId] = $sectionTasks->sortBy([
                    static fn (Task $a, Task $b): int => ($a->start_at?->getTimestamp() ?? 0) <=> ($b->start_at?->getTimestamp() ?? 0),
                    static fn (Task $a, Task $b): int => $a->id <=> $b->id,
                ])->values();
            }
        }

        $relevantSectionIdsForConsole = [];
        foreach ($ledSections as $ledEl) {
            $edId = (int) $ledEl->festival_edition_id;
            $sectionId = (int) $ledEl->section_id;
            $relevantSectionIdsForConsole[$sectionId] = $sectionId;

            $parentId = $ledEl->section?->parent_section_id;
            if ($parentId !== null && isset($editionSectionsByEditionAndSection[$edId][(int) $parentId])) {
                $parentEditionSectionBySectionId[$sectionId] = $editionSectionsByEditionAndSection[$edId][(int) $parentId];
            }

            $children = collect($childEditionSectionsByEditionAndParent[$edId][$sectionId] ?? []);
            if ($children->isNotEmpty()) {
                $childEditionSectionsByParentSectionId[$sectionId] = $children;
                foreach ($children as $childEl) {
                    $relevantSectionIdsForConsole[(int) $childEl->section_id] = (int) $childEl->section_id;
                }
            }
        }

        if ($consoleDate !== null && $relevantSectionIdsForConsole !== []) {
            $dayRequests = $this->sectionRequestRepository->getForDateAndSectionIds($consoleDate, array_values($relevantSectionIdsForConsole));
            foreach ($dayRequests as $req) {
                $requestsBySectionId[(int) $req->section_id] ??= collect();
                $requestsBySectionId[(int) $req->section_id]->push($req);
            }

            $dayIncoming = $this->dispatchRepository->getActiveForDate($consoleDate);
            foreach ($dayIncoming as $d) {
                $incomingDispatchesBySectionId[(int) $d->target_section_id] ??= collect();
                $incomingDispatchesBySectionId[(int) $d->target_section_id]->push($d);
            }
        }

        $pendingRequestIds = [];
        foreach ($ledSections as $ledEl) {
            $sectionId = (int) $ledEl->section_id;
            foreach (($requestsBySectionId[$sectionId] ?? collect())->where('status', 'pending') as $r) {
                $pendingRequestIds[(int) $r->id] = true;
            }
            foreach ($childEditionSectionsByParentSectionId[$sectionId] ?? [] as $childEl) {
                foreach (($requestsBySectionId[(int) $childEl->section_id] ?? collect())->where('status', 'pending') as $cr) {
                    $pendingRequestIds[(int) $cr->id] = true;
                }
            }
        }

        return [
            'my_checkin' => $myCheckin,
            'member_checkins_by_staff_id' => $memberCheckinsByStaffId,
            'tasks_by_section_id' => $tasksBySectionId,
            'child_edition_sections_by_parent_section_id' => $childEditionSectionsByParentSectionId,
            'parent_edition_section_by_section_id' => $parentEditionSectionBySectionId,
            'incoming_dispatches_by_section_id' => $incomingDispatchesBySectionId,
            'requests_by_section_id' => $requestsBySectionId,
            'pending_leader_request_count' => count($pendingRequestIds),
        ];
    }
}
