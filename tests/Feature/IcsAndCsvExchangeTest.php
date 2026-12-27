<?php

namespace Tests\Feature;

use App\Models\EditionSection;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\Schedule;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class IcsAndCsvExchangeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->regularUser = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    /**
     * 単一スケジュール・スケジュール一覧・マイシフトの .ics (iCalendar) エクスポートが正しいこと
     */
    public function test_ics_exports_return_valid_icalendar_payloads(): void
    {
        $schedule = Schedule::factory()->create([
            'title' => '本祭事前テスト会議',
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-10',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'location' => 'コミュニティルーム',
            'created_by' => $this->admin->id,
        ]);

        $singleRes = $this->actingAs($this->admin)->get(route('schedules.ics', $schedule));
        $singleRes->assertStatus(200);
        $this->assertStringStartsWith('text/calendar', (string) $singleRes->headers->get('Content-Type'));
        $content = (string) $singleRes->getContent();
        $this->assertStringContainsString("BEGIN:VCALENDAR\r\n", $content);
        $this->assertStringContainsString('TZID:Asia/Tokyo', $content);
        $this->assertStringContainsString('BEGIN:VEVENT', $content);
        $this->assertStringContainsString('DTSTART;TZID=Asia/Tokyo:20261010T140000', $content);
        $this->assertStringContainsString('SUMMARY:本祭事前テスト会議', $content);
        $this->assertStringContainsString('END:VCALENDAR', $content);

        $allRes = $this->actingAs($this->admin)->get(route('schedules.ics.all', ['tab' => 'all']));
        $allRes->assertStatus(200);
        $this->assertStringContainsString('SUMMARY:本祭事前テスト会議', (string) $allRes->getContent());

        // スタッフマイシフト .ics
        Carbon::setTestNow('2026-10-18 08:00:00');
        try {
            $staff = Staff::factory()->create(['name' => 'シフトICS担当', 'is_active' => true]);
            $edition = FestivalEdition::factory()->create(['year' => 2026]);
            Timetable::factory()->create(['festival_edition_id' => $edition->id, 'target_date' => '2026-10-18', 'created_by' => $this->admin->id]);
            $masterSection = Section::factory()->create(['name' => '受付班']);
            $section = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $masterSection->id]);
            $section->members()->attach($staff->id);
            $group = TaskGroup::factory()->create(['name' => '受付運営', 'section_id' => $masterSection->id]);
            Task::factory()->create([
                'task_group_id' => $group->id,
                'title' => '受付設営作業',
                'start_at' => '2026-10-18 08:30:00',
                'end_at' => '2026-10-18 10:00:00',
            ]);

            $shiftRes = $this->get(route('staff.myshift.ics', ['token' => $staff->access_token]));
            $shiftRes->assertStatus(200);
            $shiftContent = (string) $shiftRes->getContent();
            $this->assertStringContainsString('SUMMARY:[受付班 / 受付運営] 受付設営作業', $shiftContent);
            $this->assertStringContainsString('DTSTART;TZID=Asia/Tokyo:20261018T083000', $shiftContent);

            // 無効トークンは404
            $this->get(route('staff.myshift.ics', ['token' => 'invalid-token-value']))->assertStatus(404);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 出展・出店者CSVのエクスポート（BOM・数式サニタイズ）およびトランザクション付きインポートが機能すること
     */
    public function test_vendors_csv_export_and_transactional_import(): void
    {
        Vendor::create([
            'name' => '=DANGEROUS_VENDOR',
            'contact_person' => '危険テスト',
            'contact' => '090-0000-0000',
            'notes' => '+FORMULA',
        ]);

        $exportRes = $this->actingAs($this->admin)->get(route('vendors.export-csv'));
        $exportRes->assertStatus(200);
        $csvOutput = $exportRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvOutput);
        $this->assertStringContainsString("'=DANGEROUS_VENDOR", $csvOutput);
        $this->assertStringContainsString("'+FORMULA", $csvOutput);

        // 正常CSVインポート（4列新規登録）
        $validCsv = "出展・出店者名,窓口担当者,連絡先,特記事項・備考\n"
            ."新規やきそば屋,山田太郎,090-1111-2222,電源1口希望\n";
        $validFile = UploadedFile::fake()->createWithContent('vendors.csv', $validCsv);

        $importRes = $this->actingAs($this->admin)->post(route('vendors.import-csv'), [
            'csv_file' => $validFile,
        ]);
        $importRes->assertRedirect(route('vendors.index'));
        $importRes->assertSessionHas('success');
        $this->assertDatabaseHas('vendors', [
            'name' => '新規やきそば屋',
            'contact_person' => '山田太郎',
            'contact' => '090-1111-2222',
        ]);

        // バリデーションエラー行を含むCSVはロールバックされ1行目も登録されないこと
        $invalidCsv = "出展・出店者名,窓口担当者,連絡先,特記事項・備考\n"
            ."ロールバック予定店舗,担当者,090-3333-4444,\n"
            .",名称なしエラー行,090-5555-6666,\n";
        $invalidFile = UploadedFile::fake()->createWithContent('vendors_invalid.csv', $invalidCsv);

        $errorRes = $this->actingAs($this->admin)->post(route('vendors.import-csv'), [
            'csv_file' => $invalidFile,
        ]);
        $errorRes->assertSessionHasErrors('csv_file');
        $this->assertDatabaseMissing('vendors', ['name' => 'ロールバック予定店舗']);
    }

    public function test_viewer_vendors_csv_export_excludes_sensitive_columns(): void
    {
        Vendor::create([
            'name' => 'テスト公開屋号',
            'contact_person' => '非公開担当者名',
            'contact' => '090-9999-8888',
            'notes' => '非公開備考メモ',
        ]);

        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $res = $this->actingAs($viewer)->get(route('vendors.export-csv'));
        $res->assertOk();
        $csvOutput = $res->streamedContent();
        $this->assertStringContainsString('テスト公開屋号', $csvOutput);
        $this->assertStringNotContainsString('窓口担当者', $csvOutput);
        $this->assertStringNotContainsString('連絡先', $csvOutput);
        $this->assertStringNotContainsString('特記事項・備考', $csvOutput);
        $this->assertStringNotContainsString('非公開担当者名', $csvOutput);
        $this->assertStringNotContainsString('090-9999-8888', $csvOutput);
        $this->assertStringNotContainsString('非公開備考メモ', $csvOutput);
    }

    /**
     * 資機材CSVのエクスポート・認可・日本語ラベル対応インポートおよびロールバックが機能すること
     */
    public function test_equipments_csv_export_import_and_authorization(): void
    {
        $banshoWarehouse = Location::factory()->create(['name' => '番所倉庫']);
        $banshoUnderground = Location::factory()->create(['name' => '番所地下倉庫']);
        $satoStaff = Staff::factory()->create(['name' => '佐藤 外亮']);

        Equipment::factory()->committee($banshoWarehouse)->create([
            'name' => '@式テスト機材',
            'specification' => '=SPEC_FORMULA',
            'unit' => '個',
            'created_by' => $this->admin->id,
        ]);

        $exportRes = $this->actingAs($this->admin)->get(route('equipments.export-csv'));
        $exportRes->assertStatus(200);
        $csvOutput = $exportRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvOutput);
        $this->assertStringContainsString('ID,備品名,規格・寸法,区分,単位,保管場所,所有者,備考', $csvOutput);
        $this->assertStringContainsString("'@式テスト機材", $csvOutput);
        $this->assertStringContainsString("'=SPEC_FORMULA", $csvOutput);
        $this->assertStringContainsString('実行委員会管理（自前保有）', $csvOutput);
        $this->assertStringContainsString('番所倉庫', $csvOutput);

        // 日本語表記・内部キー混在の正常CSVインポート（8列）
        $validCsv = "ID,備品名,規格・寸法,区分,単位,保管場所,所有者,備考\n"
            .",CSV登録テント,1.5k×2k,イベント会社レンタル,張,番所倉庫,佐藤 外亮,業者搬入\n"
            .",CSV登録コーン,,committee,本,番所地下倉庫,,予備分\n"
            .",CSV登録ブラシ,,personal,本,,佐藤 外亮,個人持込\n";
        $validFile = UploadedFile::fake()->createWithContent('equipments.csv', $validCsv);

        // 一般ユーザー (userロール) には作成権限がないため 403
        $this->actingAs($this->regularUser)
            ->post(route('equipments.import-csv'), ['csv_file' => $validFile])
            ->assertStatus(403);

        $importRes = $this->actingAs($this->admin)->post(route('equipments.import-csv'), [
            'csv_file' => UploadedFile::fake()->createWithContent('equipments.csv', $validCsv),
        ]);
        $importRes->assertRedirect(route('equipments.index'));
        $importRes->assertSessionHas('success');

        $this->assertDatabaseHas('equipments', [
            'name' => 'CSV登録テント',
            'specification' => '1.5k×2k',
            'type' => 'rental',
            'storage_location_id' => null, // rentalは保管場所をnull正規化
            'owner_staff_id' => null,
        ]);
        $this->assertDatabaseHas('equipments', [
            'name' => 'CSV登録コーン',
            'specification' => null,
            'type' => 'committee',
            'storage_location_id' => $banshoUnderground->id,
            'owner_staff_id' => null,
        ]);
        $this->assertDatabaseHas('equipments', [
            'name' => 'CSV登録ブラシ',
            'type' => 'personal',
            'storage_location_id' => null,
            'owner_staff_id' => $satoStaff->id,
        ]);

        // 委員会備品で保管場所未指定はエラー＆ロールバック
        $missingStorageCsv = "ID,備品名,規格・寸法,区分,単位,保管場所,所有者,備考\n"
            .",ロールバック予定機材,,committee,個,番所倉庫,,\n"
            .",保管場所欠落機材,,committee,個,,,\n";
        $this->actingAs($this->admin)->post(route('equipments.import-csv'), [
            'csv_file' => UploadedFile::fake()->createWithContent('equipments_missing_loc.csv', $missingStorageCsv),
        ])->assertSessionHasErrors('csv_file');
        $this->assertDatabaseMissing('equipments', ['name' => 'ロールバック予定機材']);

        // 未登録の拠点名を含むCSVはバリデーションエラーとなり全体ロールバックされること
        $unknownLocationCsv = "ID,備品名,規格・寸法,区分,単位,保管場所,所有者,備考\n"
            .",ロールバック予定機材,,committee,個,番所倉庫,,\n"
            .",未登録拠点機材,,committee,個,存在しない倉庫,,\n";
        $unknownLocationRes = $this->actingAs($this->admin)->post(route('equipments.import-csv'), [
            'csv_file' => UploadedFile::fake()->createWithContent('equipments_unknown_loc.csv', $unknownLocationCsv),
        ]);
        $unknownLocationRes->assertSessionHasErrors('csv_file');
        $this->assertDatabaseMissing('equipments', ['name' => 'ロールバック予定機材']);

        // 区分不正行を含む場合は全体ロールバック
        $invalidCsv = "ID,備品名,規格・寸法,区分,単位,保管場所,所有者,備考\n"
            .",ロールバック予定機材,,committee,個,番所倉庫,,\n"
            .",区分不正機材,,invalid_type,個,番所倉庫,,\n";
        $errorRes = $this->actingAs($this->admin)->post(route('equipments.import-csv'), [
            'csv_file' => UploadedFile::fake()->createWithContent('equipments_invalid.csv', $invalidCsv),
        ]);
        $errorRes->assertSessionHasErrors('csv_file');
        $this->assertDatabaseMissing('equipments', ['name' => 'ロールバック予定機材']);
    }

    /**
     * 共通CSVセキュリティ基盤により、出店者CSVおよび資機材CSV取込で数式インジェクション・NULLバイト・HTML混入が拒否されること
     */
    public function test_vendor_and_equipment_csv_imports_enforce_shared_security_checks(): void
    {
        // 出店者CSVでの数式インジェクション・HTML混入拒否
        $maliciousVendorCsv = "出展・出店者名,窓口担当者,連絡先,特記事項・備考\n"
            ."=CMD|' /C calc'!A0,山田太郎,090-1111-2222,テスト\n";
        $this->actingAs($this->admin)
            ->post(route('vendors.import-csv'), [
                'csv_file' => UploadedFile::fake()->createWithContent('evil_vendor.csv', $maliciousVendorCsv),
            ])
            ->assertSessionHasErrors('csv_file');

        $htmlVendorCsv = "出展・出店者名,窓口担当者,連絡先,特記事項・備考\n"
            ."<script>alert(1)</script>,山田太郎,090-1111-2222,テスト\n";
        $this->actingAs($this->admin)
            ->post(route('vendors.import-csv'), [
                'csv_file' => UploadedFile::fake()->createWithContent('html_vendor.csv', $htmlVendorCsv),
            ])
            ->assertSessionHasErrors('csv_file');

        // 資機材CSVでのNULLバイト偽装・数式インジェクション拒否
        $nullByteEquipCsv = "ID,備品名,規格・寸法,区分,単位,保管場所,所有者,備考\n"
            .",テスト\x00機材,,rental,個,,,\n";
        $this->actingAs($this->admin)
            ->post(route('equipments.import-csv'), [
                'csv_file' => UploadedFile::fake()->createWithContent('null_equip.csv', $nullByteEquipCsv),
            ])
            ->assertSessionHasErrors('csv_file');

        $formulaEquipCsv = "ID,備品名,規格・寸法,区分,単位,保管場所,所有者,備考\n"
            .",=SUM(1;2),,rental,個,,,\n";
        $this->actingAs($this->admin)
            ->post(route('equipments.import-csv'), [
                'csv_file' => UploadedFile::fake()->createWithContent('formula_equip.csv', $formulaEquipCsv),
            ])
            ->assertSessionHasErrors('csv_file');
    }
}
