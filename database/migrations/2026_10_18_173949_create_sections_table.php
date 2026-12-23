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
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->string('name', 100)->unique();
            $table->string('section_type', 20)->default('full_day');
            $table->boolean('is_headquarters')->default(false);
            $table->string('color', 30)->default('slate');
            $table->string('icon', 50)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('display_order');
            $table->index(['section_type', 'display_order']);
            $table->index(['parent_section_id', 'display_order']);
        });

        Schema::create('edition_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->string('meeting_point', 120)->nullable()->comment('集合場所・活動拠点');
            $table->text('notes')->nullable();

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['festival_edition_id', 'section_id']);
        });

        Schema::create('edition_section_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_section_id')->constrained('edition_sections')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->string('role', 20)->default('member')->comment('班内役割: leader(班長/主担当) / member(メンバー)');
            $table->date('target_date')->nullable()->comment('対象日(NULL=全日程共通、日付指定=特定日・当日配置)');
            $table->boolean('is_day_of')->default(false)->comment('当日追加配置フラグ(false=計画配置, true=当日追加)');
            $table->boolean('is_fixed')->default(false)->comment('専任固定フラグ(true=他班応援不可)');
            $table->string('notes', 255)->nullable()->comment('配置メモ');

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['edition_section_id', 'role'], 'ess_section_role_idx');
            $table->index(['edition_section_id', 'target_date'], 'ess_section_date_idx');
            $table->index(['staff_id', 'target_date'], 'ess_staff_date_idx');
        });

        Schema::create('staff_day_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->date('target_date')->comment('対象運行日');
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->string('attendance_status', 20)->default('unconfirmed')->comment('出席状況: unconfirmed / present / late / absent');
            $table->dateTime('checked_in_at')->nullable()->comment('受付完了日時');
            $table->boolean('badge_distributed')->default(false)->comment('名札配布済（任意）');
            $table->boolean('happi_distributed')->default(false)->comment('陣羽織配布済');
            $table->boolean('materials_distributed')->default(false)->comment('資料配布済');
            $table->foreignId('checked_in_by_user_id')->nullable()->constrained('users')->nullOnDelete()->comment('受付処理ユーザー');
            $table->string('notes', 255)->nullable()->comment('受付メモ');

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['festival_edition_id', 'target_date', 'staff_id'], 'sdc_edition_date_staff_unique');
            $table->index(['target_date', 'attendance_status'], 'sdc_date_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_day_checkins');
        Schema::dropIfExists('edition_section_staff');
        Schema::dropIfExists('edition_sections');
        Schema::dropIfExists('sections');
    }
};
