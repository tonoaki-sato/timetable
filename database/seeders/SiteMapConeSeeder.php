<?php

namespace Database\Seeders;

use App\Enums\BarricadeType;
use App\Enums\SiteMapType;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCallout;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Models\User;
use App\Services\SiteMap\SiteMapConeEquipmentPaletteResolver;
use App\Services\SiteMap\SiteMapConeEquipmentSyncService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SiteMapConeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $baseMap2026 = SiteBaseMap::where('cad_version', '260813')
            ->where('svg_path', 'maps/shopping_street_base_map_260813.svg')
            ->first();

        if (! $baseMap2026) {
            return;
        }

        $baseMap2027 = SiteBaseMap::where('cad_version', '261228')
            ->where('svg_path', 'maps/shopping_street_base_map_261228.svg')
            ->first()
            ?? SiteBaseMap::where('cad_version', '261227')
                ->where('svg_path', 'maps/shopping_street_base_map_261227.svg')
                ->first()
            ?? $baseMap2026;

        $editions = FestivalEdition::whereIn('year', [2026, 2027])
            ->orderBy('year')
            ->get();

        if ($editions->isEmpty()) {
            return;
        }

        $cones = [
            [
                'id' => 31,
                'pos_x' => 370.04,
                'pos_y' => 167.32,
                'color' => 'red',
                'label' => null,
                'group_key' => 'ea96dafd-62d4-416b-9988-abe64cc8e72f',
                'notes' => null,
            ],
            [
                'id' => 32,
                'pos_x' => 370.04,
                'pos_y' => 181.49,
                'color' => 'red',
                'label' => null,
                'group_key' => 'ea96dafd-62d4-416b-9988-abe64cc8e72f',
                'notes' => null,
            ],
            [
                'id' => 33,
                'pos_x' => 370.04,
                'pos_y' => 195.67,
                'color' => 'red',
                'label' => null,
                'group_key' => 'ea96dafd-62d4-416b-9988-abe64cc8e72f',
                'notes' => null,
            ],
            [
                'id' => 34,
                'pos_x' => 370.04,
                'pos_y' => 261.81,
                'color' => 'red',
                'label' => null,
                'group_key' => '14cbb29d-988e-447e-a299-b9f29e18987f',
                'notes' => null,
            ],
            [
                'id' => 35,
                'pos_x' => 370.04,
                'pos_y' => 275.98,
                'color' => 'red',
                'label' => null,
                'group_key' => '14cbb29d-988e-447e-a299-b9f29e18987f',
                'notes' => null,
            ],
            [
                'id' => 37,
                'pos_x' => 299.50,
                'pos_y' => 307.04,
                'color' => 'red',
                'label' => null,
                'group_key' => '61d67e75-1e35-4d1b-809c-c16c46666efb',
                'notes' => null,
            ],
            [
                'id' => 38,
                'pos_x' => 309.96,
                'pos_y' => 316.61,
                'color' => 'red',
                'label' => null,
                'group_key' => '61d67e75-1e35-4d1b-809c-c16c46666efb',
                'notes' => null,
            ],
            [
                'id' => 39,
                'pos_x' => 370.04,
                'pos_y' => 307.04,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 40,
                'pos_x' => 370.04,
                'pos_y' => 320.05,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 41,
                'pos_x' => 309.66,
                'pos_y' => 394.18,
                'color' => 'red',
                'label' => null,
                'group_key' => '1174141b-9124-4651-b1e4-533e95eb0de2',
                'notes' => null,
            ],
            [
                'id' => 42,
                'pos_x' => 309.66,
                'pos_y' => 380.01,
                'color' => 'red',
                'label' => null,
                'group_key' => '1174141b-9124-4651-b1e4-533e95eb0de2',
                'notes' => null,
            ],
            [
                'id' => 43,
                'pos_x' => 309.66,
                'pos_y' => 422.05,
                'color' => 'red',
                'label' => null,
                'group_key' => '79dd42c6-debf-4e9f-a99e-e7383dac2db1',
                'notes' => null,
            ],
            [
                'id' => 44,
                'pos_x' => 309.66,
                'pos_y' => 436.22,
                'color' => 'red',
                'label' => null,
                'group_key' => '79dd42c6-debf-4e9f-a99e-e7383dac2db1',
                'notes' => null,
            ],
            [
                'id' => 45,
                'pos_x' => 309.66,
                'pos_y' => 454.15,
                'color' => 'red',
                'label' => null,
                'group_key' => 'cc4bf510-1008-45a5-a6c0-396c8736fa7f',
                'notes' => null,
            ],
            [
                'id' => 46,
                'pos_x' => 309.66,
                'pos_y' => 468.32,
                'color' => 'red',
                'label' => null,
                'group_key' => 'cc4bf510-1008-45a5-a6c0-396c8736fa7f',
                'notes' => null,
            ],
            [
                'id' => 47,
                'pos_x' => 309.66,
                'pos_y' => 579.04,
                'color' => 'red',
                'label' => null,
                'group_key' => '8f2f3108-3b95-467f-a8cd-d7f8280449c6',
                'notes' => null,
            ],
            [
                'id' => 48,
                'pos_x' => 309.66,
                'pos_y' => 593.21,
                'color' => 'red',
                'label' => null,
                'group_key' => '8f2f3108-3b95-467f-a8cd-d7f8280449c6',
                'notes' => null,
            ],
            [
                'id' => 49,
                'pos_x' => 371.26,
                'pos_y' => 610.20,
                'color' => 'red',
                'label' => null,
                'group_key' => '413e631b-6918-4e19-a9d9-5cd6af102aea',
                'notes' => null,
            ],
            [
                'id' => 50,
                'pos_x' => 371.26,
                'pos_y' => 596.03,
                'color' => 'red',
                'label' => null,
                'group_key' => '413e631b-6918-4e19-a9d9-5cd6af102aea',
                'notes' => null,
            ],
            [
                'id' => 51,
                'pos_x' => 370.62,
                'pos_y' => 640.40,
                'color' => 'red',
                'label' => null,
                'group_key' => '1c52fe4b-5e39-423f-9f6e-88e0daf8c15c',
                'notes' => null,
            ],
            [
                'id' => 52,
                'pos_x' => 370.62,
                'pos_y' => 654.54,
                'color' => 'red',
                'label' => null,
                'group_key' => '1c52fe4b-5e39-423f-9f6e-88e0daf8c15c',
                'notes' => null,
            ],
            [
                'id' => 53,
                'pos_x' => 371.43,
                'pos_y' => 693.64,
                'color' => 'red',
                'label' => null,
                'group_key' => '4445a58d-46c5-4e62-b6b6-a64e7c1b2e0c',
                'notes' => null,
            ],
            [
                'id' => 54,
                'pos_x' => 371.43,
                'pos_y' => 707.81,
                'color' => 'red',
                'label' => null,
                'group_key' => '4445a58d-46c5-4e62-b6b6-a64e7c1b2e0c',
                'notes' => null,
            ],
            [
                'id' => 60,
                'pos_x' => 371.73,
                'pos_y' => 855.99,
                'color' => 'red',
                'label' => null,
                'group_key' => '7106ff9c-01ad-48ae-9ae7-7cbb6c477ddc',
                'notes' => null,
            ],
            [
                'id' => 61,
                'pos_x' => 371.73,
                'pos_y' => 870.15,
                'color' => 'red',
                'label' => null,
                'group_key' => '7106ff9c-01ad-48ae-9ae7-7cbb6c477ddc',
                'notes' => null,
            ],
            [
                'id' => 72,
                'pos_x' => 739.09,
                'pos_y' => 186.56,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 77,
                'pos_x' => 676.62,
                'pos_y' => 261.81,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 78,
                'pos_x' => 676.62,
                'pos_y' => 269.93,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 79,
                'pos_x' => 676.62,
                'pos_y' => 278.69,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 80,
                'pos_x' => 676.62,
                'pos_y' => 301.27,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 81,
                'pos_x' => 676.62,
                'pos_y' => 314.20,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 82,
                'pos_x' => 676.62,
                'pos_y' => 329.09,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 89,
                'pos_x' => 677.22,
                'pos_y' => 565.62,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
            [
                'id' => 90,
                'pos_x' => 742.41,
                'pos_y' => 592.64,
                'color' => 'red',
                'label' => null,
                'group_key' => '8c483b16-0a3e-4d44-8de1-8e25c53eadc3',
                'notes' => null,
            ],
            [
                'id' => 91,
                'pos_x' => 742.41,
                'pos_y' => 606.80,
                'color' => 'red',
                'label' => null,
                'group_key' => '8c483b16-0a3e-4d44-8de1-8e25c53eadc3',
                'notes' => null,
            ],
            [
                'id' => 92,
                'pos_x' => 742.41,
                'pos_y' => 620.96,
                'color' => 'red',
                'label' => null,
                'group_key' => '8c483b16-0a3e-4d44-8de1-8e25c53eadc3',
                'notes' => null,
            ],
            [
                'id' => 99,
                'pos_x' => 320.20,
                'pos_y' => 824.78,
                'color' => 'red',
                'label' => null,
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 100,
                'pos_x' => 306.03,
                'pos_y' => 824.47,
                'color' => 'red',
                'label' => null,
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 101,
                'pos_x' => 291.86,
                'pos_y' => 824.50,
                'color' => 'red',
                'label' => null,
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 102,
                'pos_x' => 277.69,
                'pos_y' => 824.63,
                'color' => 'red',
                'label' => null,
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 103,
                'pos_x' => 263.52,
                'pos_y' => 824.78,
                'color' => 'red',
                'label' => null,
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 104,
                'pos_x' => 371.84,
                'pos_y' => 886.94,
                'color' => 'red',
                'label' => null,
                'group_key' => '916f42f4-006a-4264-ad6f-faa29509470d',
                'notes' => null,
            ],
            [
                'id' => 105,
                'pos_x' => 371.84,
                'pos_y' => 901.11,
                'color' => 'red',
                'label' => null,
                'group_key' => '916f42f4-006a-4264-ad6f-faa29509470d',
                'notes' => null,
            ],
            [
                'id' => 106,
                'pos_x' => 371.79,
                'pos_y' => 957.04,
                'color' => 'red',
                'label' => null,
                'group_key' => '707cae84-3791-4118-ba94-fabba9b219ef',
                'notes' => null,
            ],
            [
                'id' => 107,
                'pos_x' => 372.20,
                'pos_y' => 971.21,
                'color' => 'red',
                'label' => null,
                'group_key' => '707cae84-3791-4118-ba94-fabba9b219ef',
                'notes' => null,
            ],
            [
                'id' => 108,
                'pos_x' => 372.20,
                'pos_y' => 985.37,
                'color' => 'red',
                'label' => null,
                'group_key' => '707cae84-3791-4118-ba94-fabba9b219ef',
                'notes' => null,
            ],
            [
                'id' => 109,
                'pos_x' => 372.20,
                'pos_y' => 996.64,
                'color' => 'red',
                'label' => null,
                'group_key' => 'bc9d6328-424f-4225-be23-8586c3fd55d3',
                'notes' => null,
            ],
            [
                'id' => 110,
                'pos_x' => 372.20,
                'pos_y' => 1010.81,
                'color' => 'red',
                'label' => null,
                'group_key' => 'bc9d6328-424f-4225-be23-8586c3fd55d3',
                'notes' => null,
            ],
            [
                'id' => 111,
                'pos_x' => 372.20,
                'pos_y' => 1024.99,
                'color' => 'red',
                'label' => null,
                'group_key' => 'bc9d6328-424f-4225-be23-8586c3fd55d3',
                'notes' => null,
            ],
            [
                'id' => 112,
                'pos_x' => 306.69,
                'pos_y' => 987.40,
                'color' => 'red',
                'label' => null,
                'group_key' => '9a4a25b5-7ec6-43e2-80a3-79fb992e9f3e',
                'notes' => null,
            ],
            [
                'id' => 113,
                'pos_x' => 306.69,
                'pos_y' => 1001.57,
                'color' => 'red',
                'label' => null,
                'group_key' => '9a4a25b5-7ec6-43e2-80a3-79fb992e9f3e',
                'notes' => null,
            ],
            [
                'id' => 114,
                'pos_x' => 743.41,
                'pos_y' => 287.53,
                'color' => 'red',
                'label' => null,
                'group_key' => '780f5238-4f49-413a-87c4-6f8ff8f75251',
                'notes' => null,
            ],
            [
                'id' => 115,
                'pos_x' => 743.41,
                'pos_y' => 302.00,
                'color' => 'red',
                'label' => null,
                'group_key' => '780f5238-4f49-413a-87c4-6f8ff8f75251',
                'notes' => null,
            ],
            [
                'id' => 116,
                'pos_x' => 743.41,
                'pos_y' => 320.05,
                'color' => 'red',
                'label' => null,
                'group_key' => '19eb3481-828b-45b9-baf6-69a73e80050f',
                'notes' => null,
            ],
            [
                'id' => 117,
                'pos_x' => 743.41,
                'pos_y' => 334.22,
                'color' => 'red',
                'label' => null,
                'group_key' => '19eb3481-828b-45b9-baf6-69a73e80050f',
                'notes' => null,
            ],
            [
                'id' => 118,
                'pos_x' => 677.22,
                'pos_y' => 383.13,
                'color' => 'red',
                'label' => null,
                'group_key' => 'd6f0689e-ef21-440e-8b4b-c664b061d3eb',
                'notes' => null,
            ],
            [
                'id' => 119,
                'pos_x' => 677.22,
                'pos_y' => 397.30,
                'color' => 'red',
                'label' => null,
                'group_key' => 'd6f0689e-ef21-440e-8b4b-c664b061d3eb',
                'notes' => null,
            ],
            [
                'id' => 124,
                'pos_x' => 743.08,
                'pos_y' => 542.20,
                'color' => 'red',
                'label' => null,
                'group_key' => '0dee3424-596d-4c7d-b6e2-cc05fd425492',
                'notes' => null,
            ],
            [
                'id' => 125,
                'pos_x' => 743.08,
                'pos_y' => 556.37,
                'color' => 'red',
                'label' => null,
                'group_key' => '0dee3424-596d-4c7d-b6e2-cc05fd425492',
                'notes' => null,
            ],
            [
                'id' => 126,
                'pos_x' => 743.08,
                'pos_y' => 570.55,
                'color' => 'red',
                'label' => null,
                'group_key' => '0dee3424-596d-4c7d-b6e2-cc05fd425492',
                'notes' => null,
            ],
            [
                'id' => 127,
                'pos_x' => 743.08,
                'pos_y' => 584.72,
                'color' => 'red',
                'label' => null,
                'group_key' => '0dee3424-596d-4c7d-b6e2-cc05fd425492',
                'notes' => null,
            ],
            [
                'id' => 128,
                'pos_x' => 743.08,
                'pos_y' => 668.05,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b98c7524-43f1-4575-b6df-b39085e4c5f8',
                'notes' => null,
            ],
            [
                'id' => 129,
                'pos_x' => 743.08,
                'pos_y' => 682.22,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b98c7524-43f1-4575-b6df-b39085e4c5f8',
                'notes' => null,
            ],
            [
                'id' => 130,
                'pos_x' => 683.92,
                'pos_y' => 792.80,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b68a9801-55e4-47b7-8eb9-51d362b8b864',
                'notes' => null,
            ],
            [
                'id' => 131,
                'pos_x' => 683.92,
                'pos_y' => 778.63,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b68a9801-55e4-47b7-8eb9-51d362b8b864',
                'notes' => null,
            ],
            [
                'id' => 132,
                'pos_x' => 683.92,
                'pos_y' => 764.45,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b68a9801-55e4-47b7-8eb9-51d362b8b864',
                'notes' => null,
            ],
            [
                'id' => 133,
                'pos_x' => 683.92,
                'pos_y' => 750.28,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b68a9801-55e4-47b7-8eb9-51d362b8b864',
                'notes' => null,
            ],
            [
                'id' => 136,
                'pos_x' => 677.22,
                'pos_y' => 815.90,
                'color' => 'red',
                'label' => null,
                'group_key' => 'd13644db-beac-4e74-90a6-d6a9844b2663',
                'notes' => null,
            ],
            [
                'id' => 137,
                'pos_x' => 677.22,
                'pos_y' => 830.07,
                'color' => 'red',
                'label' => null,
                'group_key' => 'd13644db-beac-4e74-90a6-d6a9844b2663',
                'notes' => null,
            ],
            [
                'id' => 140,
                'pos_x' => 736.06,
                'pos_y' => 803.36,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b1d1b896-0388-4168-a7bf-bf79fc6319c4',
                'notes' => null,
            ],
            [
                'id' => 141,
                'pos_x' => 724.83,
                'pos_y' => 812.01,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b1d1b896-0388-4168-a7bf-bf79fc6319c4',
                'notes' => null,
            ],
            [
                'id' => 142,
                'pos_x' => 724.83,
                'pos_y' => 826.18,
                'color' => 'red',
                'label' => null,
                'group_key' => 'b1d1b896-0388-4168-a7bf-bf79fc6319c4',
                'notes' => null,
            ],
            [
                'id' => 143,
                'pos_x' => 743.08,
                'pos_y' => 826.84,
                'color' => 'red',
                'label' => null,
                'group_key' => '5a66408a-bb86-4d79-aecc-9644529e56e9',
                'notes' => null,
            ],
            [
                'id' => 144,
                'pos_x' => 743.08,
                'pos_y' => 841.01,
                'color' => 'red',
                'label' => null,
                'group_key' => '5a66408a-bb86-4d79-aecc-9644529e56e9',
                'notes' => null,
            ],
            [
                'id' => 145,
                'pos_x' => 743.08,
                'pos_y' => 855.19,
                'color' => 'red',
                'label' => null,
                'group_key' => '5a66408a-bb86-4d79-aecc-9644529e56e9',
                'notes' => null,
            ],
            [
                'id' => 146,
                'pos_x' => 743.41,
                'pos_y' => 886.92,
                'color' => 'red',
                'label' => null,
                'group_key' => 'a0b698f5-3c5e-42d0-8716-9741d47b78af',
                'notes' => null,
            ],
            [
                'id' => 147,
                'pos_x' => 743.41,
                'pos_y' => 901.09,
                'color' => 'red',
                'label' => null,
                'group_key' => 'a0b698f5-3c5e-42d0-8716-9741d47b78af',
                'notes' => null,
            ],
            [
                'id' => 148,
                'pos_x' => 743.41,
                'pos_y' => 915.27,
                'color' => 'red',
                'label' => null,
                'group_key' => 'a0b698f5-3c5e-42d0-8716-9741d47b78af',
                'notes' => null,
            ],
            [
                'id' => 149,
                'pos_x' => 743.41,
                'pos_y' => 929.44,
                'color' => 'red',
                'label' => null,
                'group_key' => 'a0b698f5-3c5e-42d0-8716-9741d47b78af',
                'notes' => null,
            ],
            [
                'id' => 150,
                'pos_x' => 743.41,
                'pos_y' => 944.50,
                'color' => 'red',
                'label' => null,
                'group_key' => 'c8dd00c6-5493-40ae-a433-c5633fee7179',
                'notes' => null,
            ],
            [
                'id' => 151,
                'pos_x' => 743.41,
                'pos_y' => 958.67,
                'color' => 'red',
                'label' => null,
                'group_key' => 'c8dd00c6-5493-40ae-a433-c5633fee7179',
                'notes' => null,
            ],
            [
                'id' => 152,
                'pos_x' => 684.25,
                'pos_y' => 869.49,
                'color' => 'red',
                'label' => null,
                'group_key' => '4e711141-bd2d-4753-81a5-3d4b268c20ce',
                'notes' => null,
            ],
            [
                'id' => 153,
                'pos_x' => 684.25,
                'pos_y' => 883.66,
                'color' => 'red',
                'label' => null,
                'group_key' => '4e711141-bd2d-4753-81a5-3d4b268c20ce',
                'notes' => null,
            ],
            [
                'id' => 157,
                'pos_x' => 684.91,
                'pos_y' => 945.60,
                'color' => 'red',
                'label' => null,
                'group_key' => '76dded22-2d80-48e7-a490-329bd58ad716',
                'notes' => null,
            ],
            [
                'id' => 158,
                'pos_x' => 684.91,
                'pos_y' => 959.77,
                'color' => 'red',
                'label' => null,
                'group_key' => '76dded22-2d80-48e7-a490-329bd58ad716',
                'notes' => null,
            ],
            [
                'id' => 159,
                'pos_x' => 684.91,
                'pos_y' => 973.52,
                'color' => 'red',
                'label' => null,
                'group_key' => '1a0e9ae4-4a04-407f-a4aa-a8d5fff284f3',
                'notes' => null,
            ],
            [
                'id' => 160,
                'pos_x' => 684.91,
                'pos_y' => 987.69,
                'color' => 'red',
                'label' => null,
                'group_key' => '1a0e9ae4-4a04-407f-a4aa-a8d5fff284f3',
                'notes' => null,
            ],
            [
                'id' => 163,
                'pos_x' => 684.91,
                'pos_y' => 1015.45,
                'color' => 'red',
                'label' => null,
                'group_key' => null,
                'notes' => null,
            ],
        ];

        $bars = [
            [
                'id' => 21,
                'start_cone_id' => 31,
                'end_cone_id' => 32,
                'bar_style' => 'yellow_black',
                'group_key' => 'ea96dafd-62d4-416b-9988-abe64cc8e72f',
                'notes' => null,
            ],
            [
                'id' => 22,
                'start_cone_id' => 32,
                'end_cone_id' => 33,
                'bar_style' => 'yellow_black',
                'group_key' => 'ea96dafd-62d4-416b-9988-abe64cc8e72f',
                'notes' => null,
            ],
            [
                'id' => 23,
                'start_cone_id' => 34,
                'end_cone_id' => 35,
                'bar_style' => 'yellow_black',
                'group_key' => '14cbb29d-988e-447e-a299-b9f29e18987f',
                'notes' => null,
            ],
            [
                'id' => 24,
                'start_cone_id' => 37,
                'end_cone_id' => 38,
                'bar_style' => 'yellow_black',
                'group_key' => '61d67e75-1e35-4d1b-809c-c16c46666efb',
                'notes' => null,
            ],
            [
                'id' => 25,
                'start_cone_id' => 41,
                'end_cone_id' => 42,
                'bar_style' => 'yellow_black',
                'group_key' => '1174141b-9124-4651-b1e4-533e95eb0de2',
                'notes' => null,
            ],
            [
                'id' => 26,
                'start_cone_id' => 43,
                'end_cone_id' => 44,
                'bar_style' => 'yellow_black',
                'group_key' => '79dd42c6-debf-4e9f-a99e-e7383dac2db1',
                'notes' => null,
            ],
            [
                'id' => 27,
                'start_cone_id' => 45,
                'end_cone_id' => 46,
                'bar_style' => 'yellow_black',
                'group_key' => 'cc4bf510-1008-45a5-a6c0-396c8736fa7f',
                'notes' => null,
            ],
            [
                'id' => 28,
                'start_cone_id' => 47,
                'end_cone_id' => 48,
                'bar_style' => 'yellow_black',
                'group_key' => '8f2f3108-3b95-467f-a8cd-d7f8280449c6',
                'notes' => null,
            ],
            [
                'id' => 29,
                'start_cone_id' => 49,
                'end_cone_id' => 50,
                'bar_style' => 'yellow_black',
                'group_key' => '413e631b-6918-4e19-a9d9-5cd6af102aea',
                'notes' => null,
            ],
            [
                'id' => 30,
                'start_cone_id' => 51,
                'end_cone_id' => 52,
                'bar_style' => 'yellow_black',
                'group_key' => '1c52fe4b-5e39-423f-9f6e-88e0daf8c15c',
                'notes' => null,
            ],
            [
                'id' => 31,
                'start_cone_id' => 53,
                'end_cone_id' => 54,
                'bar_style' => 'yellow_black',
                'group_key' => '4445a58d-46c5-4e62-b6b6-a64e7c1b2e0c',
                'notes' => null,
            ],
            [
                'id' => 36,
                'start_cone_id' => 60,
                'end_cone_id' => 61,
                'bar_style' => 'yellow_black',
                'group_key' => '7106ff9c-01ad-48ae-9ae7-7cbb6c477ddc',
                'notes' => null,
            ],
            [
                'id' => 49,
                'start_cone_id' => 90,
                'end_cone_id' => 91,
                'bar_style' => 'yellow_black',
                'group_key' => '8c483b16-0a3e-4d44-8de1-8e25c53eadc3',
                'notes' => null,
            ],
            [
                'id' => 50,
                'start_cone_id' => 91,
                'end_cone_id' => 92,
                'bar_style' => 'yellow_black',
                'group_key' => '8c483b16-0a3e-4d44-8de1-8e25c53eadc3',
                'notes' => null,
            ],
            [
                'id' => 55,
                'start_cone_id' => 99,
                'end_cone_id' => 100,
                'bar_style' => 'yellow_black',
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 56,
                'start_cone_id' => 100,
                'end_cone_id' => 101,
                'bar_style' => 'yellow_black',
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 57,
                'start_cone_id' => 101,
                'end_cone_id' => 102,
                'bar_style' => 'yellow_black',
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 58,
                'start_cone_id' => 102,
                'end_cone_id' => 103,
                'bar_style' => 'yellow_black',
                'group_key' => '4033824a-911c-4cb0-8fa8-b72e935b340a',
                'notes' => null,
            ],
            [
                'id' => 59,
                'start_cone_id' => 104,
                'end_cone_id' => 105,
                'bar_style' => 'yellow_black',
                'group_key' => '916f42f4-006a-4264-ad6f-faa29509470d',
                'notes' => null,
            ],
            [
                'id' => 60,
                'start_cone_id' => 106,
                'end_cone_id' => 107,
                'bar_style' => 'yellow_black',
                'group_key' => '707cae84-3791-4118-ba94-fabba9b219ef',
                'notes' => null,
            ],
            [
                'id' => 61,
                'start_cone_id' => 107,
                'end_cone_id' => 108,
                'bar_style' => 'yellow_black',
                'group_key' => '707cae84-3791-4118-ba94-fabba9b219ef',
                'notes' => null,
            ],
            [
                'id' => 62,
                'start_cone_id' => 109,
                'end_cone_id' => 110,
                'bar_style' => 'yellow_black',
                'group_key' => 'bc9d6328-424f-4225-be23-8586c3fd55d3',
                'notes' => null,
            ],
            [
                'id' => 63,
                'start_cone_id' => 110,
                'end_cone_id' => 111,
                'bar_style' => 'yellow_black',
                'group_key' => 'bc9d6328-424f-4225-be23-8586c3fd55d3',
                'notes' => null,
            ],
            [
                'id' => 64,
                'start_cone_id' => 112,
                'end_cone_id' => 113,
                'bar_style' => 'yellow_black',
                'group_key' => '9a4a25b5-7ec6-43e2-80a3-79fb992e9f3e',
                'notes' => null,
            ],
            [
                'id' => 65,
                'start_cone_id' => 114,
                'end_cone_id' => 115,
                'bar_style' => 'yellow_black',
                'group_key' => '780f5238-4f49-413a-87c4-6f8ff8f75251',
                'notes' => null,
            ],
            [
                'id' => 66,
                'start_cone_id' => 116,
                'end_cone_id' => 117,
                'bar_style' => 'yellow_black',
                'group_key' => '19eb3481-828b-45b9-baf6-69a73e80050f',
                'notes' => null,
            ],
            [
                'id' => 67,
                'start_cone_id' => 118,
                'end_cone_id' => 119,
                'bar_style' => 'yellow_black',
                'group_key' => 'd6f0689e-ef21-440e-8b4b-c664b061d3eb',
                'notes' => null,
            ],
            [
                'id' => 71,
                'start_cone_id' => 124,
                'end_cone_id' => 125,
                'bar_style' => 'yellow_black',
                'group_key' => '0dee3424-596d-4c7d-b6e2-cc05fd425492',
                'notes' => null,
            ],
            [
                'id' => 72,
                'start_cone_id' => 125,
                'end_cone_id' => 126,
                'bar_style' => 'yellow_black',
                'group_key' => '0dee3424-596d-4c7d-b6e2-cc05fd425492',
                'notes' => null,
            ],
            [
                'id' => 73,
                'start_cone_id' => 126,
                'end_cone_id' => 127,
                'bar_style' => 'yellow_black',
                'group_key' => '0dee3424-596d-4c7d-b6e2-cc05fd425492',
                'notes' => null,
            ],
            [
                'id' => 74,
                'start_cone_id' => 128,
                'end_cone_id' => 129,
                'bar_style' => 'yellow_black',
                'group_key' => 'b98c7524-43f1-4575-b6df-b39085e4c5f8',
                'notes' => null,
            ],
            [
                'id' => 75,
                'start_cone_id' => 130,
                'end_cone_id' => 131,
                'bar_style' => 'yellow_black',
                'group_key' => 'b68a9801-55e4-47b7-8eb9-51d362b8b864',
                'notes' => null,
            ],
            [
                'id' => 76,
                'start_cone_id' => 131,
                'end_cone_id' => 132,
                'bar_style' => 'yellow_black',
                'group_key' => 'b68a9801-55e4-47b7-8eb9-51d362b8b864',
                'notes' => null,
            ],
            [
                'id' => 77,
                'start_cone_id' => 132,
                'end_cone_id' => 133,
                'bar_style' => 'yellow_black',
                'group_key' => 'b68a9801-55e4-47b7-8eb9-51d362b8b864',
                'notes' => null,
            ],
            [
                'id' => 79,
                'start_cone_id' => 136,
                'end_cone_id' => 137,
                'bar_style' => 'yellow_black',
                'group_key' => 'd13644db-beac-4e74-90a6-d6a9844b2663',
                'notes' => null,
            ],
            [
                'id' => 81,
                'start_cone_id' => 140,
                'end_cone_id' => 141,
                'bar_style' => 'yellow_black',
                'group_key' => 'b1d1b896-0388-4168-a7bf-bf79fc6319c4',
                'notes' => null,
            ],
            [
                'id' => 82,
                'start_cone_id' => 141,
                'end_cone_id' => 142,
                'bar_style' => 'yellow_black',
                'group_key' => 'b1d1b896-0388-4168-a7bf-bf79fc6319c4',
                'notes' => null,
            ],
            [
                'id' => 83,
                'start_cone_id' => 143,
                'end_cone_id' => 144,
                'bar_style' => 'yellow_black',
                'group_key' => '5a66408a-bb86-4d79-aecc-9644529e56e9',
                'notes' => null,
            ],
            [
                'id' => 84,
                'start_cone_id' => 144,
                'end_cone_id' => 145,
                'bar_style' => 'yellow_black',
                'group_key' => '5a66408a-bb86-4d79-aecc-9644529e56e9',
                'notes' => null,
            ],
            [
                'id' => 85,
                'start_cone_id' => 146,
                'end_cone_id' => 147,
                'bar_style' => 'yellow_black',
                'group_key' => 'a0b698f5-3c5e-42d0-8716-9741d47b78af',
                'notes' => null,
            ],
            [
                'id' => 86,
                'start_cone_id' => 147,
                'end_cone_id' => 148,
                'bar_style' => 'yellow_black',
                'group_key' => 'a0b698f5-3c5e-42d0-8716-9741d47b78af',
                'notes' => null,
            ],
            [
                'id' => 87,
                'start_cone_id' => 148,
                'end_cone_id' => 149,
                'bar_style' => 'yellow_black',
                'group_key' => 'a0b698f5-3c5e-42d0-8716-9741d47b78af',
                'notes' => null,
            ],
            [
                'id' => 88,
                'start_cone_id' => 150,
                'end_cone_id' => 151,
                'bar_style' => 'yellow_black',
                'group_key' => 'c8dd00c6-5493-40ae-a433-c5633fee7179',
                'notes' => null,
            ],
            [
                'id' => 89,
                'start_cone_id' => 152,
                'end_cone_id' => 153,
                'bar_style' => 'yellow_black',
                'group_key' => '4e711141-bd2d-4753-81a5-3d4b268c20ce',
                'notes' => null,
            ],
            [
                'id' => 91,
                'start_cone_id' => 157,
                'end_cone_id' => 158,
                'bar_style' => 'yellow_black',
                'group_key' => '76dded22-2d80-48e7-a490-329bd58ad716',
                'notes' => null,
            ],
            [
                'id' => 92,
                'start_cone_id' => 159,
                'end_cone_id' => 160,
                'bar_style' => 'yellow_black',
                'group_key' => '1a0e9ae4-4a04-407f-a4aa-a8d5fff284f3',
                'notes' => null,
            ],
        ];

        $barricades = [
            [
                'id' => 5,
                'barricade_type' => 'resin_pipe',
                'pos_x' => 711.45,
                'pos_y' => 1073.56,
                'rotation' => 0,
                'label' => null,
                'notes' => null,
            ],
            [
                'id' => 7,
                'barricade_type' => 'resin_pipe',
                'pos_x' => 340.27,
                'pos_y' => 64.73,
                'rotation' => 0,
                'label' => null,
                'notes' => null,
            ],
        ];

        $paletteResolver = app(SiteMapConeEquipmentPaletteResolver::class);
        $syncService = app(SiteMapConeEquipmentSyncService::class);
        $coneEquipmentId = $paletteResolver->resolveConeEquipmentId();
        $weightEquipmentId = $paletteResolver->resolveWeightEquipmentId();
        $barEquipmentId = $paletteResolver->resolveBarEquipmentId();
        $barricadeAEquipmentId = $paletteResolver->resolveBarricadeEquipmentId(BarricadeType::TypeA->value);
        $barricadeResinEquipmentId = $paletteResolver->resolveBarricadeEquipmentId(BarricadeType::ResinPipe->value);

        $kidsBaseMap = SiteBaseMap::where('cad_version', '261216')
            ->where('svg_path', 'maps/kids_village_base_map_261216.svg')
            ->first();
        $adminUserId = User::query()->orderBy('id')->value('id');

        $kidsCones2026 = [
            ['pos_x' => 640.33, 'pos_y' => 655.01],
            ['pos_x' => 657.80, 'pos_y' => 655.01],
            ['pos_x' => 675.83, 'pos_y' => 659.25],
            ['pos_x' => 692.27, 'pos_y' => 659.25],
            ['pos_x' => 710.22, 'pos_y' => 659.25],
            ['pos_x' => 727.69, 'pos_y' => 662.43],
            ['pos_x' => 744.19, 'pos_y' => 662.43],
            ['pos_x' => 762.70, 'pos_y' => 662.43],
            ['pos_x' => 780.21, 'pos_y' => 662.43],
            ['pos_x' => 795.56, 'pos_y' => 665.59],
            ['pos_x' => 814.10, 'pos_y' => 665.59],
            ['pos_x' => 668.94, 'pos_y' => 739.78],
            ['pos_x' => 688.54, 'pos_y' => 741.89],
        ];

        $kidsCones2027 = [
            ['pos_x' => 639.64, 'pos_y' => 656.03],
            ['pos_x' => 657.06, 'pos_y' => 656.03],
            ['pos_x' => 675.19, 'pos_y' => 656.03],
            ['pos_x' => 693.31, 'pos_y' => 658.81],
            ['pos_x' => 710.04, 'pos_y' => 658.81],
            ['pos_x' => 728.16, 'pos_y' => 658.81],
            ['pos_x' => 742.10, 'pos_y' => 660.91],
            ['pos_x' => 760.92, 'pos_y' => 660.91],
            ['pos_x' => 778.35, 'pos_y' => 660.91],
            ['pos_x' => 796.47, 'pos_y' => 665.09],
            ['pos_x' => 812.50, 'pos_y' => 665.09],
            ['pos_x' => 668.21, 'pos_y' => 712.49],
            ['pos_x' => 687.73, 'pos_y' => 712.49],
        ];

        $cones2027 = [];
        foreach ($cones as $cone) {
            if ((int) $cone['id'] === 37) {
                continue;
            }
            if ((int) $cone['id'] === 38) {
                $cone['pos_x'] = 309.66;
                $cone['pos_y'] = 308.70;
            }
            $cones2027[] = $cone;
        }
        $cones2027[] = [
            'id' => 190,
            'pos_x' => 677.22,
            'pos_y' => 176.29,
            'color' => 'red',
            'label' => null,
            'group_key' => '70e47b73-a564-44e7-ab32-23b5e24167b0',
            'notes' => null,
        ];
        $cones2027[] = [
            'id' => 191,
            'pos_x' => 677.22,
            'pos_y' => 190.44,
            'color' => 'red',
            'label' => null,
            'group_key' => '70e47b73-a564-44e7-ab32-23b5e24167b0',
            'notes' => null,
        ];
        $cones2027[] = [
            'id' => 192,
            'pos_x' => 677.22,
            'pos_y' => 204.98,
            'color' => 'red',
            'label' => null,
            'group_key' => '70e47b73-a564-44e7-ab32-23b5e24167b0',
            'notes' => null,
        ];

        $bars2027 = array_values(array_filter($bars, static fn (array $bar): bool => (int) $bar['id'] !== 24));
        $bars2027[] = [
            'id' => 93,
            'start_cone_id' => 190,
            'end_cone_id' => 191,
            'bar_style' => 'yellow_black',
            'group_key' => '70e47b73-a564-44e7-ab32-23b5e24167b0',
            'notes' => null,
        ];
        $bars2027[] = [
            'id' => 94,
            'start_cone_id' => 191,
            'end_cone_id' => 192,
            'bar_style' => 'yellow_black',
            'group_key' => '70e47b73-a564-44e7-ab32-23b5e24167b0',
            'notes' => null,
        ];

        foreach ($editions as $edition) {
            $isEdition34 = (int) $edition->year === 2026;
            $isEdition35 = (int) $edition->year === 2027;
            $mapTitle = 'カラーコーン配置図 メイン通り';
            $editionCones = $isEdition35 ? $cones2027 : $cones;
            $editionBars = $isEdition35 ? $bars2027 : $bars;
            $targetBaseMap = $isEdition35 ? $baseMap2027 : $baseMap2026;
            $editionKidsCones = match (true) {
                $isEdition34 => $kidsCones2026,
                $isEdition35 => $kidsCones2027,
                default => null,
            };

            DB::transaction(function () use (
                $edition,
                $isEdition35,
                $targetBaseMap,
                $kidsBaseMap,
                $adminUserId,
                $mapTitle,
                $editionCones,
                $editionBars,
                $barricades,
                $editionKidsCones,
                $coneEquipmentId,
                $weightEquipmentId,
                $barEquipmentId,
                $barricadeAEquipmentId,
                $barricadeResinEquipmentId,
                $syncService
            ): void {
                $siteMap = SiteMap::updateOrCreate(
                    [
                        'festival_edition_id' => $edition->id,
                        'map_type' => SiteMapType::Cone->value,
                        'title' => $mapTitle,
                    ],
                    [
                        'site_base_map_id' => $targetBaseMap->id,
                        'updated_by' => $adminUserId,
                    ]
                );

                SiteMapCallout::where('site_map_id', $siteMap->id)->delete();
                SiteMapConeBar::where('site_map_id', $siteMap->id)->delete();
                SiteMapCone::where('site_map_id', $siteMap->id)->delete();
                SiteMapBarricade::where('site_map_id', $siteMap->id)->delete();

                $coneIdMap = [];
                foreach ($editionCones as $data) {
                    $cone = SiteMapCone::create([
                        'site_map_id' => $siteMap->id,
                        'equipment_id' => $coneEquipmentId,
                        'weight_equipment_id' => $weightEquipmentId,
                        'pos_x' => $data['pos_x'],
                        'pos_y' => $data['pos_y'],
                        'color' => $data['color'],
                        'label' => $data['label'],
                        'group_key' => $data['group_key'],
                        'notes' => $data['notes'],
                    ]);
                    $coneIdMap[(int) $data['id']] = $cone->id;
                }

                foreach ($editionBars as $data) {
                    $startConeId = $coneIdMap[(int) $data['start_cone_id']] ?? null;
                    $endConeId = $coneIdMap[(int) $data['end_cone_id']] ?? null;
                    if ($startConeId === null || $endConeId === null) {
                        continue;
                    }

                    SiteMapConeBar::create([
                        'site_map_id' => $siteMap->id,
                        'equipment_id' => $barEquipmentId,
                        'start_cone_id' => $startConeId,
                        'end_cone_id' => $endConeId,
                        'bar_style' => $data['bar_style'],
                        'group_key' => $data['group_key'],
                        'notes' => $data['notes'],
                    ]);
                }

                foreach ($barricades as $data) {
                    $equipId = $data['barricade_type'] === BarricadeType::ResinPipe->value
                        ? $barricadeResinEquipmentId
                        : $barricadeAEquipmentId;

                    SiteMapBarricade::create([
                        'site_map_id' => $siteMap->id,
                        'equipment_id' => $equipId,
                        'barricade_type' => $data['barricade_type'],
                        'pos_x' => $data['pos_x'],
                        'pos_y' => $data['pos_y'],
                        'rotation' => $data['rotation'],
                        'label' => $data['label'],
                        'notes' => $data['notes'],
                    ]);
                }

                if ($isEdition35) {
                    SiteMapCallout::create([
                        'site_map_id' => $siteMap->id,
                        'show_leader' => false,
                        'anchor_x' => 104.19,
                        'anchor_y' => 270.83,
                        'box_x' => 84.06,
                        'box_y' => 208.76,
                        'box_width' => 182.52,
                        'box_height' => 37.23,
                        'title' => '注意事項',
                        'body' => 'マンションや邸宅の出入り口は塞がないこと',
                        'color_theme' => 'red',
                        'font_size' => 9,
                    ]);
                }

                if ($editionKidsCones !== null && $kidsBaseMap !== null) {
                    $kidsConeMap = SiteMap::updateOrCreate(
                        [
                            'festival_edition_id' => $edition->id,
                            'site_base_map_id' => $kidsBaseMap->id,
                            'map_type' => SiteMapType::Cone->value,
                        ],
                        [
                            'title' => 'カラーコーン配置図 キッズ村',
                            'created_by' => $adminUserId,
                            'updated_by' => $adminUserId,
                        ]
                    );

                    SiteMapConeBar::where('site_map_id', $kidsConeMap->id)->delete();
                    SiteMapCone::where('site_map_id', $kidsConeMap->id)->delete();
                    SiteMapBarricade::where('site_map_id', $kidsConeMap->id)->delete();

                    foreach ($editionKidsCones as $kCone) {
                        SiteMapCone::create([
                            'site_map_id' => $kidsConeMap->id,
                            'equipment_id' => $coneEquipmentId,
                            'weight_equipment_id' => $weightEquipmentId,
                            'pos_x' => $kCone['pos_x'],
                            'pos_y' => $kCone['pos_y'],
                            'color' => 'red',
                            'label' => null,
                            'group_key' => null,
                            'notes' => null,
                        ]);
                    }
                }

                $syncService->syncRequiredQuantitiesForEdition($edition, $adminUserId);
            });
        }
    }
}
