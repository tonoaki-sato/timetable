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
        Schema::create('rental_breakdown_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->string('sub_label', 100)->nullable()->comment('上段見出し（任意）');
            $table->string('name', 100)->comment('グループ名・下段見出し');
            $table->string('display_mode', 20)->default('expand')->comment('表示方式: expand / aggregate');
            $table->string('aggregation_mode', 20)->default('sum')->comment('集計方式: sum / peak_day');
            $table->boolean('show_summary_column')->default(true)->comment('expand時に先頭へグループ計列を表示するか');
            $table->boolean('auto_include_goza')->default(false)->comment('ござ市区分全レコードを自動対象にするか');
            $table->unsignedInteger('display_order')->default(0)->comment('グループ表示順');
            $table->boolean('is_visible')->default(true)->comment('内訳表・PDF表示フラグ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['festival_edition_id', 'display_order', 'id'], 'rb_groups_edition_order_idx');
        });

        Schema::create('rental_breakdown_group_masters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_breakdown_group_id')
                ->constrained('rental_breakdown_groups', indexName: 'rb_gm_group_fk')
                ->cascadeOnDelete();
            $table->foreignId('booth_facility_master_id')
                ->constrained('booth_facility_masters', indexName: 'rb_gm_master_fk')
                ->cascadeOnDelete();
            $table->unsignedInteger('display_order')->default(0)->comment('グループ内での表示順');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['rental_breakdown_group_id', 'booth_facility_master_id'], 'rb_gm_unique');
            $table->index(['rental_breakdown_group_id', 'display_order', 'id'], 'rb_gm_group_order_idx');
            $table->index('booth_facility_master_id', 'rb_gm_master_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_breakdown_group_masters');
        Schema::dropIfExists('rental_breakdown_groups');
    }
};
