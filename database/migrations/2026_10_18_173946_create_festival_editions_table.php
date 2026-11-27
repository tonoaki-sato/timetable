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
        Schema::create('festival_editions', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique()->comment('開催年');
            $table->unsignedSmallInteger('edition_number')->nullable()->comment('開催回次（第34回等）');
            $table->string('name', 255)->comment('開催回名称');
            $table->string('status', 30)->default('planning')->comment('状態: planning/recruiting/preparing/active/completed');
            $table->text('notes')->nullable()->comment('開催回メモ');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('festival_editions');
    }
};
