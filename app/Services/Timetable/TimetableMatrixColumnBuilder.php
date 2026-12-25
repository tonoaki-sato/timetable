<?php

namespace App\Services\Timetable;

use App\DTOs\Timetable\MatrixColumnDTO;
use App\Models\EditionSection;
use App\Models\Section;
use App\Models\Task;
use Illuminate\Support\Collection;

class TimetableMatrixColumnBuilder
{
    /**
     * 担当班マスター一覧から進行表マトリックス列DTO配列を構築（2階層グループ＋個別時間帯集約対応）
     *
     * @param  Collection<int, Section>  $sections
     * @param  array<int, Collection<int, Task>>  $tasksBySectionId
     * @param  array<int, EditionSection>  $editionSectionsBySectionId
     * @return array<int, MatrixColumnDTO>
     */
    public function buildMatrixColumns(
        Collection $sections,
        array $tasksBySectionId,
        array $editionSectionsBySectionId = [],
        string $timeSlotMode = 'grouped',
    ): array {
        $timeSlotMode = $timeSlotMode === 'expanded' ? 'expanded' : 'grouped';
        $sectionById = $sections->keyBy('id');

        $topLevelFullDay = [];
        $topLevelTimeSlot = [];
        $childrenByParentId = [];

        foreach ($sections as $section) {
            $hasVisibleParent = $section->parent_section_id !== null && $sectionById->has($section->parent_section_id);
            if ($hasVisibleParent) {
                $childrenByParentId[(int) $section->parent_section_id][] = $section;
            } elseif ($section->isTimeSlot()) {
                $topLevelTimeSlot[] = $section;
            } else {
                $topLevelFullDay[] = $section;
            }
        }

        $resolveLeadShortName = static fn (Section $l): string => ($editionSectionsBySectionId[(int) $l->id] ?? null)?->presenter()->leadShortName() ?? '';
        $resolvePdfLeadSuffix = static fn (Section $l): string => ($editionSectionsBySectionId[(int) $l->id] ?? null)?->presenter()->pdfLeadSuffix() ?? '';

        $columns = [];

        foreach ($topLevelFullDay as $parent) {
            $children = collect($childrenByParentId[(int) $parent->id] ?? []);
            $groupKey = 'group-section-'.$parent->id;
            $parentPresenter = $parent->presenter();
            $parentLeadShort = $resolveLeadShortName($parent);
            $parentPdfLead = $resolvePdfLeadSuffix($parent);

            if ($children->isEmpty()) {
                $columns[] = new MatrixColumnDTO(
                    key: 'section-'.$parent->id,
                    columnType: 'full_day',
                    groupKey: $groupKey,
                    groupTitle: $parent->name,
                    groupIcon: $parentPresenter->iconLabel(),
                    groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                    groupLeadShortName: $parentLeadShort,
                    groupPdfLeadSuffix: $parentPdfLead,
                    hasGroupSpan: false,
                    title: $parent->name,
                    icon: $parentPresenter->iconLabel(),
                    matrixIcon: $parentPresenter->matrixIconLabel(),
                    leadShortName: $parentLeadShort,
                    pdfLeadSuffix: $parentPdfLead,
                    primarySection: $parent,
                    sourceSectionIds: [(int) $parent->id],
                );

                continue;
            }

            $parentHasTasks = ($tasksBySectionId[(int) $parent->id] ?? collect())->isNotEmpty();
            if ($parentHasTasks) {
                $columns[] = new MatrixColumnDTO(
                    key: 'section-'.$parent->id,
                    columnType: 'full_day',
                    groupKey: $groupKey,
                    groupTitle: $parent->name,
                    groupIcon: $parentPresenter->iconLabel(),
                    groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                    groupLeadShortName: $parentLeadShort,
                    groupPdfLeadSuffix: $parentPdfLead,
                    hasGroupSpan: true,
                    title: $parent->name,
                    icon: $parentPresenter->iconLabel(),
                    matrixIcon: $parentPresenter->matrixIconLabel(),
                    leadShortName: $parentLeadShort,
                    pdfLeadSuffix: $parentPdfLead,
                    primarySection: $parent,
                    sourceSectionIds: [(int) $parent->id],
                    groupParentSectionId: (int) $parent->id,
                );
            }

            foreach ($children->filter(fn (Section $child): bool => $child->isFullDay()) as $fullDayChild) {
                $childPresenter = $fullDayChild->presenter();
                $columns[] = new MatrixColumnDTO(
                    key: 'section-'.$fullDayChild->id,
                    columnType: 'full_day',
                    groupKey: $groupKey,
                    groupTitle: $parent->name,
                    groupIcon: $parentPresenter->iconLabel(),
                    groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                    groupLeadShortName: $parentLeadShort,
                    groupPdfLeadSuffix: $parentPdfLead,
                    hasGroupSpan: true,
                    title: $fullDayChild->name,
                    icon: $childPresenter->iconLabel(),
                    matrixIcon: $childPresenter->matrixIconLabel(),
                    leadShortName: $resolveLeadShortName($fullDayChild),
                    pdfLeadSuffix: $resolvePdfLeadSuffix($fullDayChild),
                    primarySection: $fullDayChild,
                    sourceSectionIds: [(int) $fullDayChild->id],
                    groupParentSectionId: (int) $parent->id,
                );
            }

            $tsChildren = $children->filter(fn (Section $child): bool => $child->isTimeSlot())->values();
            if ($tsChildren->isNotEmpty()) {
                if ($timeSlotMode === 'grouped') {
                    /** @var Section $firstTs */
                    $firstTs = $tsChildren->first();
                    $columns[] = new MatrixColumnDTO(
                        key: 'agg-'.$parent->id,
                        columnType: 'time_slot_aggregate',
                        groupKey: $groupKey,
                        groupTitle: $parent->name,
                        groupIcon: $parentPresenter->iconLabel(),
                        groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                        groupLeadShortName: $parentLeadShort,
                        groupPdfLeadSuffix: $parentPdfLead,
                        hasGroupSpan: true,
                        title: $parent->name.'（個別時間帯）',
                        icon: '⏱️',
                        matrixIcon: '⏱',
                        leadShortName: '',
                        pdfLeadSuffix: '',
                        primarySection: $firstTs,
                        sourceSectionIds: $tsChildren->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                        groupParentSectionId: (int) $parent->id,
                    );
                } else {
                    foreach ($tsChildren as $tsChild) {
                        $childPresenter = $tsChild->presenter();
                        $columns[] = new MatrixColumnDTO(
                            key: 'section-'.$tsChild->id,
                            columnType: 'time_slot_single',
                            groupKey: $groupKey,
                            groupTitle: $parent->name,
                            groupIcon: $parentPresenter->iconLabel(),
                            groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                            groupLeadShortName: $parentLeadShort,
                            groupPdfLeadSuffix: $parentPdfLead,
                            hasGroupSpan: true,
                            title: $tsChild->name,
                            icon: $childPresenter->iconLabel(),
                            matrixIcon: $childPresenter->matrixIconLabel(),
                            leadShortName: $resolveLeadShortName($tsChild),
                            pdfLeadSuffix: $resolvePdfLeadSuffix($tsChild),
                            primarySection: $tsChild,
                            sourceSectionIds: [(int) $tsChild->id],
                            groupParentSectionId: (int) $parent->id,
                        );
                    }
                }
            }
        }

        if ($topLevelTimeSlot !== []) {
            $standaloneCollection = collect($topLevelTimeSlot)->values();
            if ($timeSlotMode === 'grouped') {
                /** @var Section $firstStandalone */
                $firstStandalone = $standaloneCollection->first();
                $columns[] = new MatrixColumnDTO(
                    key: 'agg-standalone',
                    columnType: 'time_slot_aggregate',
                    groupKey: 'group-standalone-time-slot',
                    groupTitle: '個別時間帯作業',
                    groupIcon: '⏱️',
                    groupMatrixIcon: '⏱',
                    groupLeadShortName: '',
                    groupPdfLeadSuffix: '',
                    hasGroupSpan: false,
                    title: '個別時間帯作業',
                    icon: '⏱️',
                    matrixIcon: '⏱',
                    leadShortName: '',
                    pdfLeadSuffix: '',
                    primarySection: $firstStandalone,
                    sourceSectionIds: $standaloneCollection->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                );
            } else {
                foreach ($standaloneCollection as $tsSection) {
                    $tsPresenter = $tsSection->presenter();
                    $columns[] = new MatrixColumnDTO(
                        key: 'section-'.$tsSection->id,
                        columnType: 'time_slot_single',
                        groupKey: 'group-section-'.$tsSection->id,
                        groupTitle: $tsSection->name,
                        groupIcon: $tsPresenter->iconLabel(),
                        groupMatrixIcon: $tsPresenter->matrixIconLabel(),
                        groupLeadShortName: $resolveLeadShortName($tsSection),
                        groupPdfLeadSuffix: $resolvePdfLeadSuffix($tsSection),
                        hasGroupSpan: false,
                        title: $tsSection->name,
                        icon: $tsPresenter->iconLabel(),
                        matrixIcon: $tsPresenter->matrixIconLabel(),
                        leadShortName: $resolveLeadShortName($tsSection),
                        pdfLeadSuffix: $resolvePdfLeadSuffix($tsSection),
                        primarySection: $tsSection,
                        sourceSectionIds: [(int) $tsSection->id],
                    );
                }
            }
        }

        return $columns;
    }

    /**
     * 進行表2段グループヘッダー定義配列を構築
     *
     * @param  array<int, MatrixColumnDTO>  $columns
     * @return array<int, array{
     *     key: string,
     *     title: string,
     *     icon: string,
     *     matrix_icon: string,
     *     lead_short_name: string,
     *     pdf_lead_suffix: string,
     *     has_group_span: bool,
     *     colspan: int,
     *     column_keys: list<string>,
     *     section_ids: list<int>,
     *     columns: list<MatrixColumnDTO>
     * }>
     */
    public function buildGroupHeaders(array $columns): array
    {
        $groups = [];
        foreach ($columns as $column) {
            $gKey = $column->groupKey;
            if (! isset($groups[$gKey])) {
                $groups[$gKey] = [
                    'key' => $gKey,
                    'title' => $column->groupTitle,
                    'icon' => $column->groupIcon,
                    'matrix_icon' => $column->groupMatrixIcon,
                    'lead_short_name' => $column->groupLeadShortName,
                    'pdf_lead_suffix' => $column->groupPdfLeadSuffix,
                    'has_group_span' => $column->hasGroupSpan,
                    'colspan' => 0,
                    'column_keys' => [],
                    'section_ids' => [],
                    'columns' => [],
                ];
            }

            $groups[$gKey]['colspan']++;
            $groups[$gKey]['column_keys'][] = $column->key;
            $sectionIdsToAdd = $column->sourceSectionIds;
            if ($column->groupParentSectionId !== null) {
                $sectionIdsToAdd[] = $column->groupParentSectionId;
            }
            $groups[$gKey]['section_ids'] = array_values(array_unique(array_merge(
                $groups[$gKey]['section_ids'],
                $sectionIdsToAdd
            )));
            $groups[$gKey]['columns'][] = $column;
        }

        return array_values($groups);
    }
}
