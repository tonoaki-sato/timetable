<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. ユーザー初期データ
        $this->call(UserSeeder::class);

        // 2. スタッフ（現場ボランティア・幹事）初期データ
        $this->call(StaffSeeder::class);

        // 3. 組織・担当初期データ
        $this->call(OrganizationSeeder::class);

        // 担当班マスター・タスクグループ
        $this->call(SectionSeeder::class);
        $this->call(TaskGroupSeeder::class);

        // 4. 開催回次およびタイムテーブル＆タスク初期データ
        $this->call(FestivalEditionSeeder::class);
        $this->call(TimetableSeeder::class);

        // 5. スケジュール初期データ
        $this->call(ScheduleSeeder::class);

        // 6. 拠点種別および拠点・利用枠初期データ
        $this->call(LocationTypeSeeder::class);
        $this->call(LocationSeeder::class);

        // 7. 機材および搬入出計画・ござ市現行料金マスター初期データ
        $this->call(EquipmentSeeder::class);
        $this->call(LogisticsOperationSeeder::class);
        $this->call(GozaMasterSeeder::class);

        // 9. 機能設定初期データ
        $this->call(FeatureSettingSeeder::class);

        // 10. エリアマスターおよびブース・設備マスター／ござ市コマ割当初期データ
        $this->call(AreaSeeder::class);
        $this->call(BoothFacilityMasterSeeder::class);
        $this->call(Goza2026RosterSeeder::class);

        // 11. 白地図マスター・会場図面配置初期データ
        $this->call(SiteBaseMapSeeder::class);
        $this->call(SiteMapPlacementSeeder::class);

        // 12. カラーコーン・コーンバー・バリケード配置初期データ
        $this->call(ConeMapSeeder::class);

        // 13. 搬入・搬出経路図初期データ
        $this->call(SiteMapLogisticsSeeder::class);

        // 14. 宿場まつり来場者向けマップ初期データ
        $this->call(VisitorMapSeeder::class);
    }
}
