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
            $table->foreignId('lead_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->text('notes')->nullable();

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['festival_edition_id', 'section_id']);
            $table->index(['festival_edition_id', 'lead_staff_id']);
        });

        Schema::create('edition_section_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_section_id')->constrained('edition_sections')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->string('assignment_phase', 20)->default('planned')->comment('配置段階: planned(計画配置) / day_of(当日配置)');
            $table->string('mobility_type', 20)->default('flexible')->comment('流動性区分: flexible(流動可) / fixed(専任固定)');
            $table->date('target_date')->nullable()->comment('対象日(NULL=回次共通、日付指定=特定日・当日配置)');
            $table->text('notes')->nullable()->comment('配置メモ');

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['edition_section_id', 'target_date'], 'ess_section_date_idx');
            $table->index(['staff_id', 'target_date'], 'ess_staff_date_idx');
            $table->index(['edition_section_id', 'assignment_phase', 'mobility_type'], 'ess_section_phase_mobility_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('edition_section_staff');
        Schema::dropIfExists('edition_sections');
        Schema::dropIfExists('sections');
    }
};
