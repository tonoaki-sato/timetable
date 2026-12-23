<?php

namespace Database\Factories;

use App\Enums\PdfReportCategory;
use App\Enums\PdfReportKey;
use App\Models\EditionPdfSnapshot;
use App\Models\FestivalEdition;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EditionPdfSnapshot>
 */
class EditionPdfSnapshotFactory extends Factory
{
    protected $model = EditionPdfSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = PdfReportKey::GozaRoster;
        $dummyBinary = '%PDF-1.4 dummy content '.Str::random(16);

        return [
            'festival_edition_id' => FestivalEdition::factory(),
            'report_key' => $key->value,
            'category' => PdfReportCategory::Goza->value,
            'target_type' => null,
            'target_id' => null,
            'target_label' => null,
            'report_title' => $key->label(),
            'version_label' => '確定版 v1',
            'batch_key' => null,
            'generation_options' => [],
            'storage_disk' => 'local',
            'storage_path' => 'pdf-snapshots/edition-1/2026/'.Str::uuid().'.pdf',
            'original_filename' => 'goza_roster_2026.pdf',
            'file_size_bytes' => strlen($dummyBinary),
            'sha256_hash' => hash('sha256', $dummyBinary),
            'contains_sensitive' => false,
            'is_locked' => false,
            'notes' => null,
            'created_by' => User::factory(),
        ];
    }

    public function locked(): static
    {
        return $this->state(fn (): array => [
            'is_locked' => true,
        ]);
    }

    public function sensitive(): static
    {
        return $this->state(fn (): array => [
            'contains_sensitive' => true,
        ]);
    }

    public function forBatch(string $batchKey): static
    {
        return $this->state(fn (): array => [
            'batch_key' => $batchKey,
        ]);
    }
}
