<?php

namespace App\Actions\Staff;

use App\Enums\SectionStaffRole;
use App\Enums\StaffAttendanceStatus;
use App\Enums\StaffAttribute;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\StaffDayCheckinRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class RegisterWalkInStaffAction
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected StaffDayCheckinRepositoryInterface $checkinRepository,
    ) {}

    /**
     * 当日飛び込み参加者のスタッフ作成・即時当日配置・受付済記録を1トランザクションで実行
     *
     * @param  array{
     *     name: string,
     *     kana: string,
     *     affiliation?: ?string,
     *     edition_section_id: int,
     *     target_date: string,
     *     badge_distributed?: bool,
     *     happi_distributed?: bool,
     *     materials_distributed?: bool,
     *     notes?: ?string,
     * }  $data
     * @return array{staff: Staff, assignment: EditionSectionStaff, checkin: StaffDayCheckin}
     */
    public function execute(FestivalEdition $edition, array $data, ?int $userId = null): array
    {
        $name = trim((string) $data['name']);
        $kana = trim((string) $data['kana']);
        $affiliation = isset($data['affiliation']) && trim((string) $data['affiliation']) !== ''
            ? trim((string) $data['affiliation'])
            : null;
        $targetDate = substr(trim((string) $data['target_date']), 0, 10);
        $editionSectionId = (int) $data['edition_section_id'];
        $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;

        if ($this->staffRepository->hasPotentialDuplicate($name, $kana)) {
            throw new DomainException("「{$name}」と同名または同じフリガナのスタッフが既に登録されています。受付一覧の検索から既存スタッフを当日配置してください。");
        }

        $editionSection = $this->editionSectionRepository->findForEditionById($edition, $editionSectionId);
        if ($editionSection === null) {
            throw new DomainException('指定された配置先班はこの開催回次に属していません。');
        }

        return DB::transaction(function () use (
            $edition,
            $editionSection,
            $name,
            $kana,
            $affiliation,
            $targetDate,
            $data,
            $notes,
            $userId,
        ): array {
            $staff = $this->staffRepository->create([
                'name' => $name,
                'kana' => $kana,
                'affiliation' => $affiliation,
                'staff_attribute' => StaffAttribute::General->value,
                'is_active' => true,
                'registered_via' => 'admin',
            ]);

            $assignment = $this->editionSectionRepository->createStaffAssignment([
                'edition_section_id' => $editionSection->id,
                'staff_id' => $staff->id,
                'role' => SectionStaffRole::Member->value,
                'target_date' => $targetDate,
                'is_day_of' => true,
                'is_fixed' => false,
                'notes' => $notes,
            ]);

            $checkin = $this->checkinRepository->upsert(
                (int) $edition->id,
                $targetDate,
                (int) $staff->id,
                [
                    'attendance_status' => StaffAttendanceStatus::Present->value,
                    'checked_in_at' => now(),
                    'badge_distributed' => (bool) ($data['badge_distributed'] ?? false),
                    'happi_distributed' => (bool) ($data['happi_distributed'] ?? false),
                    'materials_distributed' => (bool) ($data['materials_distributed'] ?? false),
                    'checked_in_by_user_id' => $userId,
                    'notes' => $notes,
                ]
            );

            $assignment->setRelation('editionSection', $editionSection);
            $assignment->setRelation('staff', $staff);

            return [
                'staff' => $staff,
                'assignment' => $assignment,
                'checkin' => $checkin,
            ];
        });
    }
}
