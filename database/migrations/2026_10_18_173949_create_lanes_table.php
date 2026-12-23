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
            $table->foreignId('parent_lane_id')->nullable()->constrained('lanes')->nullOnDelete();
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
            $table->index(['parent_lane_id', 'display_order']);
        });

        Schema::create('edition_lanes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->foreignId('lane_id')->constrained('lanes')->restrictOnDelete();
            $table->foreignId('lead_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->text('notes')->nullable();

            // 2038年問題対策として DATETIME 型を採用
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['festival_edition_id', 'lane_id']);
            $table->index(['festival_edition_id', 'lead_staff_id']);
        });

        Schema::create('edition_lane_fixed_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_lane_id')->constrained('edition_lanes')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['edition_lane_id', 'staff_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('edition_lane_fixed_staff');
        Schema::dropIfExists('edition_lanes');
        Schema::dropIfExists('lanes');
    }
};
