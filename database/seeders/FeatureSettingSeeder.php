<?php

namespace Database\Seeders;

use App\Models\FeatureSetting;
use Illuminate\Database\Seeder;

class FeatureSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'description' => 'ボランティア・現場スタッフによるWebセルフ登録受付機能',
                'is_enabled' => false,
                'opened_at' => null,
                'closed_at' => null,
                'notice_message' => null,
            ]
        );
    }
}
