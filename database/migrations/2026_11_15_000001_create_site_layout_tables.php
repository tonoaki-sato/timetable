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
        // 1. 現場配置図面マスター
        Schema::create('layout_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->string('name')->comment('図面名称（例: メイン通り商店街配置図）');
            $table->string('version_tag', 50)->default('初版')->comment('版数タグ（例: 20260927版）');
            $table->text('notes')->nullable()->comment('図面全体の特記事項・運用メモ');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('timetable_id');
        });

        // 2. 会場エリアマスター（timetables / layout_maps から独立し全運行日で共有）
        Schema::create('layout_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('name')->unique()->comment('エリア名（例: 北川駐車場内, メイン通りA列（東側歩道）, キッズ村）');
            $table->text('notes')->nullable()->comment('エリアの特記事項・設備メモ等');
            $table->integer('display_order')->default(0)->comment('表示順');
            $table->boolean('is_active')->default(true)->comment('有効フラグ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['is_active', 'display_order', 'id'], 'layout_areas_active_order_id_idx');
            $table->index(['display_order', 'id'], 'layout_areas_order_id_idx');
            $table->index('location_id');
        });

        // 3. 現場配置アイテム（出店ブース・衛生現場インフラ設備 統合テーブル）
        Schema::create('layout_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layout_map_id')->constrained('layout_maps')->cascadeOnDelete();
            $table->foreignId('layout_area_id')->nullable()->constrained('layout_areas')->restrictOnDelete();
            $table->string('item_type', 30)->default('booth')->comment('種別: booth(出店ブース), facility(現場設備)');
            $table->string('code', 30)->comment('識別コード（コマ番号 A01〜 または 設備コード W-01〜）');
            $table->string('name')->nullable()->comment('名称（ブース個別表示名または設備名。未入力時ブースはvendor名を表示）');
            $table->string('status', 30)->default('confirmed')->comment('状態: tentative(未定), confirmed(確定)');
            $table->string('category', 50)->nullable()->comment('出店区分(goza_cooked_food等) または 設備種別(water_supply, first_aid等)');
            $table->string('booth_type', 50)->nullable()->comment('ブース形態(tent, pipe_tent, open_stall, kitchen_car, partner_building)');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('goza_application_id')->nullable()->constrained('goza_applications')->nullOnDelete()->comment('ござ市申込ID');
            $table->foreignId('extinguisher_allocation_id')->nullable()->constrained('goza_extinguisher_allocations')->nullOnDelete()->comment('消火器配布割当ID');
            $table->decimal('booth_units', 4, 1)->default(1.0)->comment('占有区画数');
            $table->string('fire_usage_type', 20)->default('none')->comment('火気区分: none/electricity_only/fire');
            $table->boolean('is_own_storefront')->default(false)->comment('自店舗前出店フラグ');
            $table->boolean('has_in_store_handwash')->default(false)->comment('自店舗内手洗い対応可フラグ');
            $table->string('location_description')->nullable()->comment('近接店舗・建物・設置場所の目安');
            $table->text('notes')->nullable()->comment('取扱品目・展示内容・特記事項・メモ（product_items統合）');
            $table->integer('display_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['layout_map_id', 'item_type']);
            $table->unique(['layout_map_id', 'code'], 'layout_items_map_code_unique');
            $table->index(['layout_map_id', 'layout_area_id', 'display_order', 'code'], 'layout_items_map_area_order_code_idx');
            $table->index(['vendor_id', 'item_type', 'code']);
            $table->index('goza_application_id');
            $table->index('extinguisher_allocation_id');
        });

        // 4. 現場配置アイテムの使用資機材（マスター資機材との紐づけ・非ござ市ブースおよび現場設備）
        Schema::create('layout_item_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layout_item_id')->constrained('layout_items')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1)->comment('使用数量（1以上）');
            $table->string('notes', 255)->nullable()->comment('設置・用途補足メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['layout_item_id', 'equipment_id'], 'layout_item_equipments_item_equip_unique');
            $table->index('equipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('layout_item_equipments');
        Schema::dropIfExists('layout_items');
        Schema::dropIfExists('layout_areas');
        Schema::dropIfExists('layout_maps');
    }
};
