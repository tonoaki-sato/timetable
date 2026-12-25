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
        // 1. カラーコーン配置テーブル（ウェイトは1:1セットとして自動連動）
        Schema::create('site_map_cones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->foreignId('weight_equipment_id')->nullable()->constrained('equipments')->restrictOnDelete();
            $table->decimal('pos_x', 10, 2)->default(0.00)->comment('設置中心X座標 (PDF pt)');
            $table->decimal('pos_y', 10, 2)->default(0.00)->comment('設置中心Y座標 (PDF pt)');
            $table->string('color', 20)->default('red')->comment('コーン色 (red, yellow, blue, green, orange)');
            $table->string('label', 50)->nullable()->comment('任意識別ラベル');
            $table->string('group_key', 36)->nullable()->comment('連結グループUUID');
            $table->text('notes')->nullable()->comment('個別メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('site_map_id', 'site_map_cones_map_idx');
            $table->index('equipment_id', 'site_map_cones_equip_idx');
            $table->index('weight_equipment_id', 'site_map_cones_weight_equip_idx');
            $table->index('group_key');
        });

        // 2. コーン間連結コーンバーテーブル（単独配置不可・必ず2本のコーン間を連結）
        Schema::create('site_map_cone_bars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->foreignId('start_cone_id')->constrained('site_map_cones')->cascadeOnDelete();
            $table->foreignId('end_cone_id')->constrained('site_map_cones')->cascadeOnDelete();
            $table->string('bar_style', 30)->default('yellow_black')->comment('バー種別 (yellow_black, red_white, blue_white, green_white)');
            $table->string('group_key', 36)->nullable()->comment('連結グループUUID');
            $table->text('notes')->nullable()->comment('個別メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('site_map_id', 'site_map_cone_bars_map_idx');
            $table->index('equipment_id', 'site_map_cone_bars_equip_idx');
            $table->index('start_cone_id');
            $table->index('end_cone_id');
        });

        // 3. バリケード配置テーブル（A型バリケード / 樹脂製単管バリケード）
        Schema::create('site_map_barricades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->string('barricade_type', 30)->default('type_a')->comment('バリケード種別 (type_a, resin_pipe)');
            $table->decimal('pos_x', 10, 2)->default(0.00)->comment('中心X座標 (PDF pt)');
            $table->decimal('pos_y', 10, 2)->default(0.00)->comment('中心Y座標 (PDF pt)');
            $table->integer('rotation')->default(0)->comment('回転角度 (0-359度)');
            $table->string('label', 50)->nullable()->comment('任意識別ラベル');
            $table->text('notes')->nullable()->comment('個別メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('site_map_id', 'site_map_barricades_map_idx');
            $table->index('equipment_id', 'site_map_barricades_equip_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_map_barricades');
        Schema::dropIfExists('site_map_cone_bars');
        Schema::dropIfExists('site_map_cones');
    }
};
