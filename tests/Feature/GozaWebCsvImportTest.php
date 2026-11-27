<?php

namespace Tests\Feature;

use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaMemberType;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\GozaMasterSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GozaWebCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $viewer;

    private FestivalEdition $edition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UserSeeder::class);
        $this->seed(StaffSeeder::class);
        $this->seed(TimetableSeeder::class);
        $this->seed(LocationTypeSeeder::class);
        $this->seed(LocationSeeder::class);
        $this->seed(EquipmentSeeder::class);
        $this->seed(GozaMasterSeeder::class);

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->edition = FestivalEdition::where('year', 2026)->firstOrFail();
    }

    public function test_viewer_cannot_access_import_routes(): void
    {
        $this->actingAs($this->viewer)->get(route('goza.applications.import'))->assertStatus(403);
    }

    public function test_28_column_csv_preview_cleansing_and_commit_flow(): void
    {
        // 既存出店者（名寄せ・要注意警告テスト）
        $existingVendor = Vendor::factory()->watchlisted()->create([
            'name' => '宿場団子店',
            'contact' => '045-111-2222',
            'email' => 'dango@example.jp',
        ]);

        // 既取込レコード（重複検知テスト用 external_csv_id = 9001）
        GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $existingVendor->id,
            'application_code' => 'GZ-2026-0001',
            'external_csv_id' => '9001',
        ]);

        $header = implode(',', [
            'ID', '申込日時', '種別', '区分', '出店責任者', '屋号', '住所', '電話', 'メール', '代理者',
            '出店予定人数', '参加者名簿提出済み', '参加者氏名', '紹介者', '店舗種類', '品目', '詳細説明', '加熱機器',
            '区画数', 'タープテント', 'ウエイト', '机', '椅子', '出店料小計', 'レンタル小計', '合計金額', 'ご相談メモ', '確認済み',
        ]);

        // 行1: 既取込ID (9001) -> 重複スキップ
        // 行2: 新規Web申込 (9002) - 既存出店者名寄せ、タープ1・ウエイト0警告、代理者電話番号警告、複数区分メモ警告、セル内改行
        // 行3: テスト申込 (9003) - テスト除外候補
        // 行4: 外部手動登録 (9004) - 電動かき氷(食品販売店C + 電気調理)
        $csv = "\xEF\xBB\xBF".$header."\r\n"
            ."9001,2026-07-01 10:00,Web,一般,鈴木一郎,重複店舗,住所1,045-999-0000,dup@example.jp,,2,はい,鈴木一郎,,一般店A（物販・展示）,雑貨,小物,なし,1,0,0,1,2,5000,1600,6600,,済\r\n"
            ."9002,2026-07-02 11:00,Web,加盟店,田中次郎,宿場団子店,横浜市保土ケ谷区1-2,０４５ー１１１ー２２２２,dango@example.jp,090-1234-5678,3,はい,\"田中次郎\r\n田中花子\",,食品販売店B（仕入品販売）,和菓子,包装済み,,2,1,0,1,0,4000,3000,7000,\"2区画で複数区分混在希望\",済\r\n"
            ."9003,2026-07-03 12:00,Web,一般,テスト太郎,テスト店舗,住所3,045-222-3333,test@example.jp,,1,いいえ,,,一般店A（物販・展示）,テスト商品,,,,0,0,0,0,5000,0,5000,テスト送信,\r\n"
            ."9004,2026-07-04 13:00,手動,一般,佐藤三郎,氷茶屋,住所4,045-444-5555,,,2,はい,佐藤三郎,,食品販売店C（現地加熱調理）,かき氷,シロップ掛け,電気かき氷機,1,1,4,1,2,12000,5600,17600,,済\r\n";

        $file = UploadedFile::fake()->createWithContent('goza_web_applications.csv', $csv);

        $previewRes = $this->actingAs($this->operator)->post(route('goza.applications.import.preview'), [
            'festival_edition_id' => $this->edition->id,
            'csv_file' => $file,
        ]);

        $previewRes->assertRedirect(route('goza.applications.import'));
        $token = session('goza_csv_active_token');
        $this->assertNotEmpty($token);

        // プレビュー画面の警告・検知・名寄せ・スクリプト表示確認
        $pageRes = $this->actingAs($this->operator)->get(route('goza.applications.import'));
        $pageRes->assertStatus(200);
        $pageRes->assertSee('同一外部IDが既に取り込み済みのため重複スキップ対象です');
        $pageRes->assertSee('代理者欄に電話番号らしき数値が入力されています');
        $pageRes->assertSee('タープテント希望ありですがウエイト数量が0です');
        $pageRes->assertSee('ご相談メモに区分混在・区画調整等の要望があります');
        $pageRes->assertSee('料金再計算差異あり');
        $pageRes->assertSee('テスト申込候補');
        $pageRes->assertSee('要注意・出禁フラグ');
        $this->assertMatchesRegularExpression('/goza-csv-import(?:-[a-zA-Z0-9_-]+)?\.js/', (string) $pageRes->getContent());

        // 一括確定コミット
        $commitRes = $this->actingAs($this->operator)->post(route('goza.applications.import.commit'), [
            'preview_token' => $token,
            'rows' => [
                0 => ['action' => 'import'], // 重複なのでスキップされるべき
                1 => ['action' => 'import', 'vendor_id' => $existingVendor->id],
                2 => ['action' => 'test_excluded'],
                3 => ['action' => 'import'],
            ],
        ]);

        $commitRes->assertRedirect(route('goza.applications.index', ['festival_edition_id' => $this->edition->id]));

        // 9001 は重複しないこと
        $this->assertSame(1, GozaApplication::where('festival_edition_id', $this->edition->id)->where('external_csv_id', '9001')->count());

        // 9002 は加盟店 2区画 (2,000 + 4,500 = 6,500) + タープ 2,000 + 机 1,000 = 9,500 円
        $app9002 = GozaApplication::with(['lines', 'equipments'])->where('external_csv_id', '9002')->firstOrFail();
        $this->assertSame($existingVendor->id, $app9002->vendor_id);
        $this->assertSame(GozaApplicationSource::ExternalWeb->value, $app9002->source);
        $this->assertSame(GozaMemberType::Member->value, $app9002->member_type);
        $this->assertSame(6500, $app9002->booth_fee_subtotal);
        $this->assertSame(3000, $app9002->rental_fee_subtotal);
        $this->assertSame(9500, $app9002->total_fee);

        // 9003 はテスト除外
        $app9003 = GozaApplication::where('external_csv_id', '9003')->firstOrFail();
        $this->assertSame(GozaApplicationStatus::TestExcluded->value, $app9003->status);

        // 9004 は外部手動・food_onsite_cooking・electricity_only・ウエイト4個(4*500=2000)
        $app9004 = GozaApplication::with(['lines', 'equipments'])->where('external_csv_id', '9004')->firstOrFail();
        $this->assertSame(GozaApplicationSource::ExternalManual->value, $app9004->source);
        $this->assertSame(GozaBoothCategory::FoodOnsiteCooking->value, $app9004->lines->first()?->booth_category);
        $this->assertSame(GozaFireUsageType::ElectricityOnly->value, $app9004->fire_usage_type);
        $this->assertSame(17600, $app9004->total_fee);
    }

    public function test_28_column_csv_import_blocks_formula_injection_html_and_null_bytes(): void
    {
        $header = implode(',', [
            'ID', '申込日時', '種別', '区分', '出店責任者', '屋号', '住所', '電話', 'メール', '代理者',
            '出店予定人数', '参加者名簿提出済み', '参加者氏名', '紹介者', '店舗種類', '品目', '詳細説明', '加熱機器',
            '区画数', 'タープテント', 'ウエイト', '机', '椅子', '出店料小計', 'レンタル小計', '合計金額', 'ご相談メモ', '確認済み',
        ]);

        $evilPayloads = [
            "100,2026-07-01,Web,一般,山田,=CMD|' /C calc'!A0,住所,045-111-2222,a@example.jp,,1,はい,,,一般店A,物販,,,,1,0,0,0,0,5000,0,5000,,",
            '101,2026-07-01,Web,一般,山田,<script>alert(1)</script>,住所,045-111-2222,a@example.jp,,1,はい,,,一般店A,物販,,,,1,0,0,0,0,5000,0,5000,,',
            "102,2026-07-01,Web,一般,山田,正常\x00屋号,住所,045-111-2222,a@example.jp,,1,はい,,,一般店A,物販,,,,1,0,0,0,0,5000,0,5000,,",
        ];

        foreach ($evilPayloads as $idx => $rowLine) {
            $csv = $header."\n".$rowLine."\n";
            $file = UploadedFile::fake()->createWithContent("evil_{$idx}.csv", $csv);
            $this->actingAs($this->operator)->post(route('goza.applications.import.preview'), [
                'festival_edition_id' => $this->edition->id,
                'csv_file' => $file,
            ])->assertSessionHasErrors('csv_file');
        }
    }
}
