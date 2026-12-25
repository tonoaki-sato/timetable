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
        // 1. レンタル単価マスター兼改定履歴（年度非依存・随時改定）
        Schema::create('equipment_rental_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipments')->cascadeOnDelete();
            $table->unsignedInteger('unit_price')->comment('税抜レンタル参考単価（円）');
            $table->date('revised_at')->comment('改定日');
            $table->string('notes', 255)->nullable()->comment('改定理由・社会情勢メモ');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->comment('改定記録者');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['equipment_id', 'revised_at', 'id'], 'equip_rental_prices_lookup_idx');
        });

        // 2. 開催回次ごとのレンタル発注・見積ヘッダー
        Schema::create('rental_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->unique()->constrained('festival_editions')->cascadeOnDelete();
            $table->string('vendor_name', 120)->default('')->comment('手配先レンタル会社名');
            $table->string('status', 20)->default('draft')->comment('ステータス: draft, quoted, ordered, confirmed');
            $table->decimal('tax_rate', 4, 1)->default(10.0)->comment('適用消費税率（%・スナップショット）');
            $table->text('notes')->nullable()->comment('見積番号・見積日・発注日・条件メモ');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete()->comment('最終更新者');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        // 3. 資機材明細・諸経費・値引き 統合明細テーブル
        Schema::create('rental_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_order_id')->constrained('rental_orders')->cascadeOnDelete();
            $table->string('line_type', 20)->default('equipment')->comment('明細種別: equipment, expense, discount');
            $table->foreignId('equipment_id')->nullable()->constrained('equipments')->nullOnDelete()->comment('資機材マスターID（自由品目・諸経費等はNULL）');
            $table->string('name', 255)->comment('品目名・項目名スナップショット');
            $table->string('unit', 20)->default('個')->comment('単位スナップショット');
            $table->unsignedInteger('quantity')->default(0)->comment('発注数量');
            $table->integer('unit_price')->default(0)->comment('適用税抜単価（スナップショット・値引きは負数）');
            $table->string('notes', 255)->nullable()->comment('備考・根拠メモ');
            $table->unsignedInteger('display_order')->default(0)->comment('表示順');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['rental_order_id', 'equipment_id'], 'rental_order_lines_order_equip_unique');
            $table->index(['rental_order_id', 'line_type', 'display_order'], 'rental_order_lines_order_type_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_order_lines');
        Schema::dropIfExists('rental_orders');
        Schema::dropIfExists('equipment_rental_prices');
    }
};
