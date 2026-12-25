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
    }
};
