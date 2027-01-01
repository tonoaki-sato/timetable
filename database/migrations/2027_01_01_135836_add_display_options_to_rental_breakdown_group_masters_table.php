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
        Schema::table('rental_breakdown_group_masters', function (Blueprint $table): void {
            $table->boolean('is_visible')
                ->default(true)
                ->after('display_order')
                ->comment('個別列の表示フラグ（falseでも集計には含める）');
            $table->string('custom_header_top', 100)
                ->nullable()
                ->after('is_visible')
                ->comment('個別表示名 1段目（任意・未指定時は自動解決）');
            $table->string('custom_header_bottom', 100)
                ->nullable()
                ->after('custom_header_top')
                ->comment('個別表示名 2段目（任意・未指定時は自動解決）');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rental_breakdown_group_masters', function (Blueprint $table): void {
            $table->dropColumn([
                'custom_header_bottom',
                'custom_header_top',
                'is_visible',
            ]);
        });
    }
};
