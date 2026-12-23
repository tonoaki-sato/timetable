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
        Schema::create('task_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete()->comment('担当班マスターID（未割当可）');
            $table->string('name', 100)->unique()->comment('タスクグループ名');
            $table->string('color', 30)->default('slate')->comment('識別カラー');
            $table->string('icon', 50)->nullable()->comment('アイコン絵文字');
            $table->text('description')->nullable()->comment('グループ概要・申し送り');
            $table->unsignedInteger('display_order')->default(0)->comment('表示順');
            $table->boolean('is_active')->default(true)->comment('有効フラグ');

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['section_id', 'display_order'], 'task_groups_section_order_idx');
            $table->index(['is_active', 'display_order'], 'task_groups_active_order_idx');
        });

        Schema::create('edition_task_group_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete()->comment('開催回次ID');
            $table->foreignId('task_group_id')->constrained('task_groups')->cascadeOnDelete()->comment('タスクグループID');
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete()->comment('担当スタッフID');
            $table->string('role', 20)->default('member')->comment('担当ロール: lead(主担当) / member(担当)');
            $table->date('target_date')->nullable()->comment('対象日(NULL=回次共通、日付指定=特定日のみ)');
            $table->text('notes')->nullable()->comment('担当メモ');

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['festival_edition_id', 'task_group_id', 'target_date'], 'etgs_ed_tg_date_idx');
            $table->index(['festival_edition_id', 'staff_id', 'target_date'], 'etgs_ed_staff_date_idx');
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_group_id')->constrained('task_groups')->restrictOnDelete()->comment('タスクグループID');
            $table->string('task_type', 20)->default('spot')->comment('タスク種別: spot / routine');
            $table->string('title')->comment('作業タスク名');
            $table->text('content')->nullable()->comment('作業内容・手順');
            $table->string('location')->nullable()->comment('実施場所');
            $table->dateTime('start_at')->comment('開始日時');
            $table->dateTime('end_at')->comment('終了日時');
            $table->unsignedSmallInteger('required_people_count')->nullable()->comment('目安人数（必要人員数・未設定可）');
            $table->boolean('is_at_least')->default(false)->comment('目安人数「以上」フラグ（true: ○名以上）');
            $table->boolean('is_critical')->default(false)->comment('最優先フラグ');

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['start_at', 'end_at'], 'tasks_start_end_idx');
            $table->index(['task_group_id', 'start_at'], 'tasks_group_start_idx');
            $table->index(['task_group_id', 'task_type', 'start_at'], 'tasks_group_type_start_idx');
        });

        Schema::create('section_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->nullable()->constrained('festival_editions')->nullOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->date('target_date');
            $table->foreignId('requested_by_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('request_type', 30)->comment('staffing:人員応援要請, equipment:必要機材申請');
            $table->unsignedSmallInteger('requested_count')->default(1)->comment('要請人数または必要機材数量');
            $table->string('equipment_name')->nullable()->comment('必要機材名');
            $table->text('reason')->nullable()->comment('理由・備考・受け渡し場所');
            $table->string('status', 30)->default('pending')->index()->comment('pending / approved / resolved / rejected');
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['target_date', 'section_id', 'status']);
            $table->index(['festival_edition_id', 'target_date', 'status'], 'sr_edition_date_status_idx');
            $table->index(['status', 'id']);
            $table->index(['section_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('section_requests');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('edition_task_group_staff');
        Schema::dropIfExists('task_groups');
    }
};
