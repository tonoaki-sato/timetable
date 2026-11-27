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
        Schema::create('timetables', function (Blueprint $table) {
            $table->id()->comment('ID');
            $table->foreignId('festival_edition_id')->nullable()->constrained('festival_editions')->nullOnDelete()->comment('開催回次ID');
            $table->date('target_date')->unique()->comment('対象日');
            $table->string('name')->comment('タイムテーブル名');
            $table->text('description')->nullable()->comment('説明');
            $table->time('start_time')->comment('開始時間');
            $table->time('end_time')->comment('終了時間');
            $table->time('goza_reception_start_time')->default('09:00:00')->comment('ござ市当日受付開始時刻');
            $table->json('road_periods')->nullable()->comment('道路規制時間帯[]');
            $table->json('festival_periods')->nullable()->comment('お祭り時間帯[]');
            $table->string('status', 30)->default('draft')->comment('ステータス');
            $table->foreignId('site_base_map_id')->nullable()->constrained('site_base_maps')->nullOnDelete()->comment('使用白地図マスターID');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('作成者');
            $table->dateTime('created_at')->nullable()->comment('作成日時');
            $table->dateTime('updated_at')->nullable()->comment('更新日時');

            $table->index(['status', 'target_date', 'start_time']);
            $table->index('site_base_map_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetables');
    }
};
