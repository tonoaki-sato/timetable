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
            $table->string('type', 30)->default('committee')->comment('資材区分: committee(委員会備品), rental(レンタル), personal(個人持込)');
            $table->string('name')->comment('品名（カラーコーン、給水設備、パイプテント等）');
            $table->string('specification', 100)->nullable()->comment('規格・寸法（例: 1.5k×2k, 1800×600 H700, 3kVA等）');
            $table->string('unit', 20)->default('個')->comment('単位（本・台・張・セット・一式等）');
            $table->foreignId('storage_location_id')
                ->nullable()
                ->constrained('locations')
                ->restrictOnDelete()
                ->comment('保管場所（拠点マスターID・委員会備品は必須、個人持込は任意、レンタルはNULL）');
            $table->foreignId('owner_staff_id')
                ->nullable()
                ->constrained('staff')
                ->restrictOnDelete()
                ->comment('所有者（スタッフID・個人持込機材で必須）');
            $table->text('description')->nullable()->comment('仕様・備考メモ');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['type', 'name', 'id'], 'equipments_type_name_id_idx');
            $table->index('storage_location_id');
            $table->index('owner_staff_id');
        });

        Schema::create('festival_edition_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete()->comment('開催回次ID');
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete()->comment('資機材マスターID');
            $table->unsignedInteger('required_quantity')->nullable()->comment('必要数量（開催年次別・全種別）');
            $table->unsignedInteger('stock_quantity')->nullable()->comment('在庫数（開催年次別・委員会備品のみ）');
            $table->unsignedInteger('bring_in_quantity')->nullable()->comment('持込数（開催年次別・個人持込のみ）');
            $table->string('notes', 255)->nullable()->comment('年次別メモ（破損・買足し・調整理由等）');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete()->comment('最終更新者ユーザーID');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['festival_edition_id', 'equipment_id'], 'edition_equipments_edition_equip_unique');
            $table->index('equipment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('festival_edition_equipments');
        Schema::dropIfExists('equipments');
    }
};
