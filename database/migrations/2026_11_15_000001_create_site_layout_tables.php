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
        // 1. エリアマスター（全運行日で共有）
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('name')->unique()->comment('エリア名（例: 北川駐車場内, メイン通りA列（東側歩道）, キッズ村）');
            $table->text('notes')->nullable()->comment('エリアの特記事項・設備メモ等');
            $table->integer('display_order')->default(0)->comment('表示順');
            $table->boolean('is_active')->default(true)->comment('有効フラグ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['is_active', 'display_order', 'id'], 'areas_active_order_id_idx');
            $table->index(['display_order', 'id'], 'areas_order_id_idx');
            $table->index('location_id');
        });

        // 2. ブース・設備マスター（主: 開催年次ごとの出店ブース・現場設備コア台帳）
        Schema::create('booth_facility_masters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->constrained('areas')->restrictOnDelete();
            $table->string('code', 30)->comment('識別コード（コマ番号 A01〜 または 設備コード W-01〜）');
            $table->string('name')->nullable()->comment('名称（ブース個別表示名または設備名。未入力時ブースはvendor名を表示）');
            $table->string('category', 50)->comment('統合区分（BoothFacilityCategory: 出店区分6種 / 設備種別8種）');
            $table->string('participation_days', 20)->default('both')->comment('参加日程（ParticipationDay: both=両日 / day1=1日目 / day2=2日目）');
            $table->string('booth_type', 50)->nullable()->comment('設置形態(tent, pipe_tent, open_stall, kitchen_car, partner_building, free_area)');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('location_description')->nullable()->comment('近接店舗・建物・設置場所の目安');
            $table->text('notes')->nullable()->comment('取扱品目・展示内容・特記事項・申し送りメモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['festival_edition_id', 'code'], 'bfm_edition_code_unique');
            $table->index(['festival_edition_id', 'category'], 'bfm_edition_category_idx');
            $table->index(['festival_edition_id', 'participation_days'], 'bfm_edition_participation_idx');
            $table->index(['festival_edition_id', 'area_id', 'code'], 'bfm_edition_area_code_idx');
            $table->index(['vendor_id', 'category', 'code'], 'bfm_vendor_category_code_idx');
        });

        // 3. ブース・設備マスターの使用資機材（マスター資機材との紐づけ）
        Schema::create('booth_facility_master_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booth_facility_master_id')
                ->constrained('booth_facility_masters', indexName: 'bfm_equipments_master_id_foreign')
                ->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1)->comment('使用数量（1以上）');
            $table->string('notes', 255)->nullable()->comment('設置・用途補足メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['booth_facility_master_id', 'equipment_id'], 'bfm_equipments_master_equip_unique');
            $table->index('equipment_id');
        });

        // 4. ござ市コマ割当（従: ブース枠とござ市申込の紐づけ・占有区画数）
        Schema::create('goza_booth_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booth_facility_master_id')->constrained('booth_facility_masters')->cascadeOnDelete()->unique();
            $table->foreignId('goza_application_id')->constrained('goza_applications')->cascadeOnDelete();
            $table->decimal('booth_units', 4, 1)->default(1.0)->comment('当該コマ占有区画数');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('goza_application_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goza_booth_assignments');
        Schema::dropIfExists('booth_facility_master_equipments');
        Schema::dropIfExists('booth_facility_masters');
        Schema::dropIfExists('areas');
    }
};
