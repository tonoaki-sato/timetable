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
        // 1. 搬入・搬出経路図 拠点ポイントテーブル（補助）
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

        // 2. 搬入・搬出経路図 移動経路テーブル（主: 移動順・タイミング・経路）
        Schema::create('site_map_logistics_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->unsignedSmallInteger('step_number')->default(1)->comment('移動順 (1, 2, 3...)');
            $table->string('day_phase', 30)->default('day1_morning')->comment('移動タイミング (LogisticsDayPhase Enum)');
            $table->string('start_time', 10)->nullable()->comment('開始時刻目安 (HH:mm)');
            $table->string('end_time', 10)->nullable()->comment('終了時刻目安 (HH:mm)');
            $table->string('timing_note', 120)->nullable()->comment('タイミング補足');
            $table->string('operator_label', 60)->nullable()->comment('作業主体・立会メモ');
            $table->string('direction', 20)->default('carry_in')->comment('移動種別 (LogisticsRouteDirection Enum)');
            $table->string('title', 100)->comment('移動タイトル');
            $table->foreignId('from_point_id')->nullable()->constrained('site_map_logistics_points')->nullOnDelete();
            $table->foreignId('to_point_id')->nullable()->constrained('site_map_logistics_points')->nullOnDelete();
            $table->string('color_hex', 7)->default('#2563EB')->comment('経路・矢印色HEX');
            $table->string('stroke_style', 20)->default('solid')->comment('線種 (solid, dashed, dotted)');
            $table->decimal('stroke_width', 4, 2)->default(2.40)->comment('線幅 (PDF pt)');
            $table->json('waypoints')->comment('折れ線頂点座標配列 [{"x": float, "y": float}, ...]');
            $table->decimal('label_pos_x', 8, 2)->nullable()->comment('ラベル手動配置X座標 (PDF pt)');
            $table->decimal('label_pos_y', 8, 2)->nullable()->comment('ラベル手動配置Y座標 (PDF pt)');
            $table->text('notes')->nullable()->comment('車両条件・誘導・安全上の注意点');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['site_map_id', 'step_number'], 'sml_routes_map_step_idx');
            $table->index(['site_map_id', 'day_phase'], 'sml_routes_map_phase_idx');
        });

        // 3. 搬入・搬出経路 従属移動機材テーブル（従: 移動する機材・数量）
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_map_logistics_route_equipments');
        Schema::dropIfExists('site_map_logistics_routes');
        Schema::dropIfExists('site_map_logistics_points');
    }
};
