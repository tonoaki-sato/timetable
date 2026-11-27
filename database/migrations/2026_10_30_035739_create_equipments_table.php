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
        Schema::create('equipments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->nullable()->unique()->comment('資材管理コード');
            $table->string('name')->comment('資材名（カラーコーン、給水設備、パイプテント等）');
            $table->string('specification', 100)->nullable()->comment('規格・寸法（例: 1.5k×2k, 1800×600 H700, 3kVA等）');
            $table->string('category', 30)->default('other')->index()->comment('分類（タープテント用三方幕とパイプテント用三方幕を分離）');
            $table->string('type', 30)->default('committee')->comment('資材区分: committee(委員会管理), rental(レンタル), personal(私物)');
            $table->string('checkout_rule', 30)->default('free')->comment('持出ルール: free, permission_required, leader_only');
            $table->integer('quantity')->nullable()->default(null)->comment('保有数量（自前・私物の基準数値。レンタル時はNULL）');
            $table->boolean('is_approximate_quantity')->default(false)->comment('概数管理フラグ（true: 約○個として扱う）');
            $table->string('unit', 20)->default('個')->comment('単位（本・台・張・セット・一式等）');
            $table->boolean('is_purchasable_on_shortage')->default(false)->comment('不足時新規購入判定対象フラグ');
            $table->foreignId('storage_location_id')
                ->nullable()
                ->constrained('locations')
                ->nullOnDelete()
                ->comment('定常保管場所（拠点マスターID）');
            $table->text('description')->nullable()->comment('仕様・備考メモ');
            $table->integer('display_order')->default(0)->comment('表示順序');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('storage_location_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipments');
    }
};
