<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 統合白地図図面ヘッダテーブル（開催年次ごとに複数図面・種別管理、版管理なし）
        Schema::create('site_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->foreignId('site_base_map_id')->constrained('site_base_maps')->restrictOnDelete();
            $table->string('title', 120)->comment('図面タイトル');
            $table->string('map_type', 40)->comment('図面種別 (SiteMapType Enum)');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['festival_edition_id', 'map_type', 'id'], 'site_maps_edition_type_id_idx');
            $table->index('site_base_map_id', 'site_maps_base_map_idx');
        });

        // 会場図面配置テーブル (site_map_placements) — ブース・設備配置図データ
        Schema::create('site_map_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('booth_facility_master_id')->constrained('booth_facility_masters')->cascadeOnDelete();
            $table->string('code', 30)->nullable()->comment('図面識別コード（コマ番号 A01〜 または 設備コード W-01〜）');
            $table->string('shape', 50)->default('booth_with_tent')->comment('CADシンボル形状 (SiteMapShape Enum)');
            $table->string('color_override', 20)->nullable()->comment('枠・文字色上書き（テーマ名または #RRGGBB。null時はマスター区分から自動導出）');
            $table->string('label_override', 255)->nullable()->comment('図面表示テキスト上書き（改行・略称用。null時は主データ参照）');
            $table->decimal('font_size', 5, 2)->nullable()->comment('文字サイズpt (null時は自動最適化)');
            $table->decimal('pos_x', 10, 2)->default(0.00)->comment('図面上X座標 (PDF pt)');
            $table->decimal('pos_y', 10, 2)->default(0.00)->comment('図面上Y座標 (PDF pt)');
            $table->decimal('width', 10, 2)->default(13.86)->comment('幅 (PDF pt)');
            $table->decimal('height', 10, 2)->default(13.86)->comment('高さ (PDF pt)');
            $table->integer('rotation')->default(0)->comment('回転角度 (0〜315)');
            $table->boolean('is_rotation_locked')->default(false)->comment('通り沿い配置による回転ロック');
            $table->boolean('show_hygiene_circle')->default(true)->comment('給水20m衛生円表示フラグ');
            $table->integer('arc_start_angle')->default(0)->comment('衛生円弧開始角度 (度)');
            $table->integer('arc_end_angle')->default(360)->comment('衛生円弧終了角度 (度)');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['site_map_id', 'booth_facility_master_id'], 'site_map_placements_map_bfm_unique');
            $table->unique(['site_map_id', 'code'], 'site_map_placements_map_code_unique');
            $table->index(['site_map_id', 'shape'], 'site_map_placements_map_shape_idx');
            $table->index('booth_facility_master_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_map_placements');
        Schema::dropIfExists('site_maps');
    }
};
