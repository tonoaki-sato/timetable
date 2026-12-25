<?php

namespace Tests\Unit;

use App\Enums\SectionStaffRole;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffRepositoryLeaderCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_active_leader_count_excludes_members_and_counts_only_leaders(): void
    {
        $edition = FestivalEdition::factory()->create();
        $section = Section::factory()->create();
        $editionSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $section->id,
        ]);

        $leader = Staff::factory()->create(['is_active' => true]);
        $member = Staff::factory()->create(['is_active' => true]);
        $inactiveLeader = Staff::factory()->create(['is_active' => false]);

        EditionSectionStaff::factory()->create([
            'edition_section_id' => $editionSection->id,
            'staff_id' => $leader->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        EditionSectionStaff::factory()->create([
            'edition_section_id' => $editionSection->id,
            'staff_id' => $member->id,
            'role' => SectionStaffRole::Member->value,
        ]);
        EditionSectionStaff::factory()->create([
            'edition_section_id' => $editionSection->id,
            'staff_id' => $inactiveLeader->id,
            'role' => SectionStaffRole::Leader->value,
        ]);

        $count = app(StaffRepositoryInterface::class)->getActiveLeaderCount();

        $this->assertSame(1, $count);
    }
}
