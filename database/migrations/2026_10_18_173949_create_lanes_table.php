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
        Schema::create('lanes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('lane_type', 20)->default('full_day');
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
            $table->index(['lane_type', 'display_order']);
        });

        Schema::create('timetable_lanes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->foreignId('lane_id')->constrained('lanes')->restrictOnDelete();
            $table->foreignId('parent_timetable_lane_id')->nullable()->constrained('timetable_lanes')->nullOnDelete();
            $table->foreignId('lead_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->unsignedInteger('display_order')->default(0);
            $table->text('notes')->nullable();

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['timetable_id', 'display_order']);
            $table->index(['timetable_id', 'parent_timetable_lane_id']);
            $table->unique(['timetable_id', 'lane_id']);
        });

        Schema::create('timetable_lane_fixed_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_lane_id')->constrained('timetable_lanes')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['timetable_lane_id', 'staff_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetable_lane_fixed_staff');
        Schema::dropIfExists('timetable_lanes');
        Schema::dropIfExists('lanes');
    }
};
