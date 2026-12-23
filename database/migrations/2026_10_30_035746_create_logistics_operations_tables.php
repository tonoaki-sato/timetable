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
        Schema::create('logistics_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->string('day_phase', 30)->default('pre_day')->comment('フェーズ: other, pre_day, day1_morning, day1_evening, day2_morning, day2_evening, post_day');
            $table->string('operation_type', 30)->default('move')->comment('作業種別: storage_out, vendor_receive, move, night_storage, return_storage, vendor_pickup, vendor_full, other');
            $table->string('title', 120)->comment('作業（便）タイトル');
            $table->date('target_date')->nullable()->comment('実施予定日 (YYYY-MM-DD)');
            $table->string('start_time', 10)->nullable()->comment('開始予定時刻 (HH:mm)');
            $table->string('end_time', 10)->nullable()->comment('完了目標時刻 (HH:mm)');
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete()->comment('出発拠点ID');
            $table->string('from_location', 120)->nullable()->comment('出発場所テキスト');
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete()->comment('到着拠点ID');
            $table->string('to_location', 120)->nullable()->comment('到着場所テキスト');
            $table->string('operator_type', 30)->default('committee')->comment('作業主体: committee, event_company, joint');
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete()->comment('主担当班ID');
            $table->boolean('witness_required')->default(false)->comment('立会必須フラグ');
            $table->foreignId('witness_staff_id')->nullable()->constrained('staff')->nullOnDelete()->comment('立会・責任者スタッフID');
            $table->string('status', 20)->default('planned')->comment('進捗ステータス: planned, in_progress, completed, cancelled');
            $table->string('source_key', 60)->nullable()->comment('自動連携・標準識別キー');
            $table->text('notes')->nullable()->comment('注意事項・申し送りメモ');
            $table->unsignedInteger('display_order')->default(0)->comment('並び順');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['festival_edition_id', 'source_key'], 'logistics_ops_edition_source_key_unique');
            $table->index(['festival_edition_id', 'day_phase', 'target_date', 'start_time'], 'logistics_ops_edition_schedule_idx');
            $table->index('section_id');
            $table->index('status');
        });

        Schema::create('logistics_operation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logistics_operation_id')->constrained('logistics_operations')->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipments')->nullOnDelete()->comment('資機材マスターID（自由入力荷物はNULL）');
            $table->string('item_name', 120)->comment('品目表示名');
            $table->unsignedInteger('quantity')->nullable()->comment('運搬数量');
            $table->string('unit', 20)->nullable()->comment('単位');
            $table->string('quantity_note', 120)->nullable()->comment('数量・扱い補足メモ');
            $table->boolean('is_checked')->default(false)->comment('検品・積込チェック済フラグ');
            $table->timestamp('checked_at')->nullable()->comment('チェック完了日時');
            $table->unsignedInteger('display_order')->default(0)->comment('便内明細表示順');
            $table->timestamps();

            $table->index(['logistics_operation_id', 'display_order'], 'logistics_items_op_order_idx');
            $table->index('equipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('logistics_operation_items');
        Schema::dropIfExists('logistics_operations');
    }
};
