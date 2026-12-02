<?php

namespace Database\Seeders;

use App\Actions\Logistics\GenerateStandardLogisticsAction;
use App\Enums\LogisticsOperationStatus;
use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Models\User;
use Illuminate\Database\Seeder;

class LogisticsOperationSeeder extends Seeder
{
    /**
     * 開催回次ごとの標準搬入出作業（便）および対象機材明細を投入する。
     */
    public function run(): void
    {
        $adminId = (User::where('role', 'admin')->first() ?? User::first())?->id;
        $action = app(GenerateStandardLogisticsAction::class);

        $editions = FestivalEdition::with('timetables')->orderBy('year')->get();

        foreach ($editions as $edition) {
            $action->execute($edition, overwrite: false, createdBy: $adminId);
        }

        $edition2027 = $editions->firstWhere('year', 2027);
        if ($edition2027 !== null) {
            LogisticsOperation::query()
                ->where('festival_edition_id', $edition2027->id)
                ->where('source_key', 'std_pre_vendor_receive')
                ->update(['status' => LogisticsOperationStatus::Completed->value]);
        }
    }
}
