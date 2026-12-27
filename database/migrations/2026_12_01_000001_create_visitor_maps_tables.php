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
        Schema::create('visitor_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('subtitle', 200)->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('layout_template', 30)->default('two_side_split');
            $table->string('paper_size', 10)->default('A3');
            $table->string('theme_style', 30)->default('shukuba_edo');
            $table->string('theme_bg_color', 20)->default('#F9F2E2');
            $table->string('base_map_source', 20)->default('builtin');
            $table->string('custom_base_map_path', 255)->nullable();
            $table->string('custom_base_map_mime', 60)->nullable();
            $table->string('custom_south_base_map_path', 255)->nullable();
            $table->string('custom_south_base_map_mime', 60)->nullable();
            $table->string('north_emblem_path', 255)->nullable();
            $table->string('south_emblem_path', 255)->nullable();
            $table->string('canvas_viewbox', 60)->default('0 0 960 330');
            $table->boolean('show_legend')->default(true);
            $table->string('footer_note', 255)->nullable();
            $table->string('credit_text', 150)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['festival_edition_id', 'status']);
        });

        Schema::create('visitor_map_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_map_id')->constrained('visitor_maps')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 60);
            $table->string('color_hex', 7)->default('#D9532F');
            $table->string('icon_key', 30)->default('store');
            $table->integer('display_order')->default(10);
            $table->boolean('is_visible_in_legend')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['visitor_map_id', 'code']);
        });

        Schema::create('visitor_map_spots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_map_id')->constrained('visitor_maps')->cascadeOnDelete();
            $table->foreignId('visitor_map_category_id')->nullable()->constrained('visitor_map_categories')->nullOnDelete();
            $table->string('map_section', 20)->default('north');
            $table->foreignId('booth_facility_master_id')->nullable()->constrained('booth_facility_masters')->nullOnDelete();
            $table->foreignId('site_map_placement_id')->nullable()->constrained('site_map_placements')->nullOnDelete();
            $table->integer('pin_number')->default(1);
            $table->string('booth_code', 40)->nullable();
            $table->string('name', 100);
            $table->string('sub_category', 60)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_cancelled')->default(false);
            $table->boolean('show_on_map')->default(true);
            $table->boolean('show_in_card_list')->default(true);
            $table->string('toilet_type', 20)->nullable();
            $table->boolean('has_nursing_room')->default(false);
            $table->decimal('pin_x', 8, 2)->nullable();
            $table->decimal('pin_y', 8, 2)->nullable();
            $table->string('label_text', 80)->nullable();
            $table->decimal('label_x', 8, 2)->nullable();
            $table->decimal('label_y', 8, 2)->nullable();
            $table->boolean('show_leader_line')->default(false);
            $table->integer('display_order')->default(0);
            $table->text('notes')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['visitor_map_id', 'map_section', 'pin_number']);
        });

        Schema::create('visitor_map_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_map_id')->constrained('visitor_maps')->cascadeOnDelete();
            $table->string('map_section', 20)->default('north');
            $table->foreignId('booth_facility_master_id')->nullable()->constrained('booth_facility_masters')->nullOnDelete();
            $table->foreignId('site_map_placement_id')->nullable()->constrained('site_map_placements')->nullOnDelete();
            $table->string('facility_kind', 30);
            $table->string('label', 80)->nullable();
            $table->decimal('pos_x', 8, 2)->default(0.00);
            $table->decimal('pos_y', 8, 2)->default(0.00);
            $table->decimal('scale', 4, 2)->default(1.00);
            $table->integer('rotation')->default(0);
            $table->string('color_hex', 7)->nullable();
            $table->boolean('show_in_legend')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['visitor_map_id', 'map_section']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visitor_map_facilities');
        Schema::dropIfExists('visitor_map_spots');
        Schema::dropIfExists('visitor_map_categories');
        Schema::dropIfExists('visitor_maps');
    }
};
