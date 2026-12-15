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
        Schema::create('cone_map_cones', function (Blueprint $table) {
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

            $table->index('site_map_id', 'cone_map_cones_map_idx');
            $table->index('equipment_id', 'cone_map_cones_equip_idx');
            $table->index('weight_equipment_id', 'cone_map_cones_weight_equip_idx');
            $table->index('group_key');
        });

        // 2. コーン間連結コーンバーテーブル（単独配置不可・必ず2本のコーン間を連結）
        Schema::create('cone_map_bars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->foreignId('start_cone_id')->constrained('cone_map_cones')->cascadeOnDelete();
            $table->foreignId('end_cone_id')->constrained('cone_map_cones')->cascadeOnDelete();
            $table->string('bar_style', 30)->default('yellow_black')->comment('バー種別 (yellow_black, red_white, blue_white, green_white)');
            $table->decimal('length_cm', 6, 2)->default(200.00)->comment('物理長さ (cm)');
            $table->decimal('diameter_cm', 5, 2)->default(3.40)->comment('物理太さ (cm)');
            $table->string('group_key', 36)->nullable()->comment('連結グループUUID');
            $table->text('notes')->nullable()->comment('個別メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('site_map_id', 'cone_map_bars_map_idx');
            $table->index('equipment_id', 'cone_map_bars_equip_idx');
            $table->index('start_cone_id');
            $table->index('end_cone_id');
        });

        // 3. バリケード配置テーブル（A型バリケード / 樹脂製単管バリケード）
        Schema::create('cone_map_barricades', function (Blueprint $table) {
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

            $table->index('site_map_id', 'cone_map_barricades_map_idx');
            $table->index('equipment_id', 'cone_map_barricades_equip_idx');
        });

        // 4. カラーコーン配置図 吹き出し（注意事項）テーブル
        Schema::create('cone_map_callouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('target_cone_id')->nullable()->constrained('cone_map_cones')->nullOnDelete();
            $table->foreignId('target_barricade_id')->nullable()->constrained('cone_map_barricades')->nullOnDelete();
            $table->decimal('anchor_x', 10, 2)->default(0.00)->comment('引出線先端X座標 (PDF pt)');
            $table->decimal('anchor_y', 10, 2)->default(0.00)->comment('引出線先端Y座標 (PDF pt)');
            $table->decimal('box_x', 10, 2)->default(0.00)->comment('吹き出し枠左上X座標 (PDF pt)');
            $table->decimal('box_y', 10, 2)->default(0.00)->comment('吹き出し枠左上Y座標 (PDF pt)');
            $table->decimal('box_width', 10, 2)->default(76.00)->comment('吹き出し枠幅 (PDF pt)');
            $table->decimal('box_height', 10, 2)->default(28.00)->comment('吹き出し枠高さ (PDF pt)');
            $table->string('title', 100)->nullable()->comment('見出し');
            $table->text('body')->comment('注意事項本文');
            $table->string('color_theme', 20)->default('amber')->comment('配色テーマ (amber, red, blue, slate)');
            $table->decimal('font_size', 5, 2)->nullable()->comment('文字サイズpt (null時は自動)');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('site_map_id', 'cone_map_callouts_map_idx');
        });

        // 5. 搬入・搬出経路図 拠点ポイントテーブル（補助）
        Schema::create('site_map_logistics_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('point_type', 30)->default('staging')->comment('拠点種別 (LogisticsPointType Enum)');
            $table->string('label', 100)->comment('ポイント表示ラベル');
            $table->decimal('pos_x', 10, 2)->default(0.00)->comment('配置X座標 (PDF pt)');
            $table->decimal('pos_y', 10, 2)->default(0.00)->comment('配置Y座標 (PDF pt)');
            $table->string('color_hex', 7)->nullable()->comment('強調色HEX');
            $table->text('notes')->nullable()->comment('現場メモ');
            $table->unsignedInteger('display_order')->default(10)->comment('表示順');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['site_map_id', 'display_order'], 'sml_points_map_order_idx');
        });

        // 6. 搬入・搬出経路図 移動経路テーブル（主: 移動順・タイミング・経路）
        Schema::create('site_map_logistics_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->unsignedSmallInteger('step_number')->default(1)->comment('移動順 (1, 2, 3...)');
            $table->string('day_phase', 30)->default('day1_morning')->comment('移動タイミング (LogisticsDayPhase Enum)');
            $table->string('start_time', 10)->nullable()->comment('開始時刻目安 (HH:mm)');
            $table->string('end_time', 10)->nullable()->comment('終了時刻目安 (HH:mm)');
            $table->string('timing_note', 120)->nullable()->comment('タイミング補足');
            $table->string('direction', 20)->default('carry_in')->comment('移動種別 (LogisticsRouteDirection Enum)');
            $table->string('title', 100)->comment('移動タイトル');
            $table->foreignId('from_point_id')->nullable()->constrained('site_map_logistics_points')->nullOnDelete();
            $table->foreignId('to_point_id')->nullable()->constrained('site_map_logistics_points')->nullOnDelete();
            $table->string('color_hex', 7)->default('#2563EB')->comment('経路・矢印色HEX');
            $table->string('stroke_style', 20)->default('solid')->comment('線種 (solid, dashed, dotted)');
            $table->decimal('stroke_width', 4, 2)->default(2.40)->comment('線幅 (PDF pt)');
            $table->json('waypoints')->comment('折れ線頂点座標配列 [{"x": float, "y": float}, ...]');
            $table->text('notes')->nullable()->comment('車両条件・誘導・安全上の注意点');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['site_map_id', 'step_number'], 'sml_routes_map_step_idx');
            $table->index(['site_map_id', 'day_phase'], 'sml_routes_map_phase_idx');
        });

        // 7. 搬入・搬出経路 従属移動機材テーブル（従: 移動する機材・数量）
        Schema::create('site_map_logistics_route_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_logistics_route_id')
                ->constrained('site_map_logistics_routes', indexName: 'sml_route_equip_route_fk')
                ->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1)->comment('当該ステップでの移動数量');
            $table->string('notes', 255)->nullable()->comment('積載・運搬補足メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['site_map_logistics_route_id', 'equipment_id'], 'sml_route_equip_unique');
            $table->index('equipment_id', 'sml_route_equip_eq_idx');
        });

        // 8. 搬入・搬出経路図 吹き出し（注意事項）テーブル
        Schema::create('site_map_logistics_callouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('target_route_id')->nullable()->constrained('site_map_logistics_routes')->nullOnDelete();
            $table->foreignId('target_point_id')->nullable()->constrained('site_map_logistics_points')->nullOnDelete();
            $table->decimal('anchor_x', 10, 2)->default(0.00)->comment('引出線先端X座標 (PDF pt)');
            $table->decimal('anchor_y', 10, 2)->default(0.00)->comment('引出線先端Y座標 (PDF pt)');
            $table->decimal('box_x', 10, 2)->default(0.00)->comment('吹き出し枠左上X座標 (PDF pt)');
            $table->decimal('box_y', 10, 2)->default(0.00)->comment('吹き出し枠左上Y座標 (PDF pt)');
            $table->decimal('box_width', 10, 2)->default(80.00)->comment('吹き出し枠幅 (PDF pt)');
            $table->decimal('box_height', 10, 2)->default(28.00)->comment('吹き出し枠高さ (PDF pt)');
            $table->string('title', 100)->nullable()->comment('見出し');
            $table->text('body')->comment('注意事項本文');
            $table->string('color_theme', 20)->default('blue')->comment('配色テーマ (amber, red, blue, slate)');
            $table->decimal('font_size', 5, 2)->nullable()->comment('文字サイズpt (null時は自動)');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('site_map_id', 'sml_callouts_map_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_map_logistics_callouts');
        Schema::dropIfExists('site_map_logistics_route_equipments');
        Schema::dropIfExists('site_map_logistics_routes');
        Schema::dropIfExists('site_map_logistics_points');
        Schema::dropIfExists('cone_map_callouts');
        Schema::dropIfExists('cone_map_barricades');
        Schema::dropIfExists('cone_map_bars');
        Schema::dropIfExists('cone_map_cones');
    }
};
