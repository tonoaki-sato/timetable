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
        Schema::create('edition_pdf_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('festival_edition_id')->constrained('festival_editions')->cascadeOnDelete();
            $table->string('report_key', 64);
            $table->string('category', 32);
            $table->string('target_type', 64)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_label', 160)->nullable();
            $table->string('report_title', 160);
            $table->string('version_label', 100);
            $table->char('batch_key', 36)->nullable();
            $table->json('generation_options')->nullable();
            $table->string('storage_disk', 32)->default('local');
            $table->string('storage_path', 255);
            $table->string('original_filename', 255);
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->char('sha256_hash', 64);
            $table->boolean('contains_sensitive')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['festival_edition_id', 'report_key', 'created_at'], 'idx_edition_pdf_snap_edition_key_created');
            $table->index(['festival_edition_id', 'category', 'created_at'], 'idx_edition_pdf_snap_edition_cat_created');
            $table->index(['festival_edition_id', 'batch_key'], 'idx_edition_pdf_snap_edition_batch');
            $table->index(['festival_edition_id', 'target_type', 'target_id'], 'idx_edition_pdf_snap_edition_target');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('edition_pdf_snapshots');
    }
};
