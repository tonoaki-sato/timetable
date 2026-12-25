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
        Schema::create('site_map_callouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_map_id')->constrained('site_maps')->cascadeOnDelete();
            $table->foreignId('target_placement_id')->nullable()->constrained('site_map_placements')->nullOnDelete();
            $table->foreignId('target_cone_id')->nullable()->constrained('site_map_cones')->nullOnDelete();
            $table->foreignId('target_barricade_id')->nullable()->constrained('site_map_barricades')->nullOnDelete();
            $table->foreignId('target_route_id')->nullable()->constrained('site_map_logistics_routes')->nullOnDelete();
            $table->foreignId('target_point_id')->nullable()->constrained('site_map_logistics_points')->nullOnDelete();
            $table->boolean('show_leader')->default(true)->comment('引出線を表示するか（false時は独立メモ）');
            $table->decimal('anchor_x', 8, 2)->default(0.00)->comment('引出線先端X座標 (PDF pt)');
            $table->decimal('anchor_y', 8, 2)->default(0.00)->comment('引出線先端Y座標 (PDF pt)');
            $table->decimal('box_x', 8, 2)->default(0.00)->comment('枠左上X座標 (PDF pt)');
            $table->decimal('box_y', 8, 2)->default(0.00)->comment('枠左上Y座標 (PDF pt)');
            $table->decimal('box_width', 8, 2)->default(76.00)->comment('枠幅 (PDF pt)');
            $table->decimal('box_height', 8, 2)->default(28.00)->comment('枠高さ (PDF pt)');
            $table->string('title', 80)->nullable()->comment('見出し');
            $table->string('body', 500)->comment('本文');
            $table->string('color_theme', 16)->default('amber')->comment('配色テーマ (amber, red, blue, slate)');
            $table->decimal('font_size', 5, 2)->nullable()->comment('文字サイズpt (null時は自動)');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('site_map_id', 'site_map_callouts_map_idx');
            $table->index('target_placement_id', 'site_map_callouts_placement_idx');
            $table->index('target_cone_id', 'site_map_callouts_cone_idx');
            $table->index('target_barricade_id', 'site_map_callouts_barricade_idx');
            $table->index('target_route_id', 'site_map_callouts_route_idx');
            $table->index('target_point_id', 'site_map_callouts_point_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_map_callouts');
    }
};
