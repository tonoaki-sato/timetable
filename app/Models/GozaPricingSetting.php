<?php

namespace App\Models;

use Database\Factories\GozaPricingSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'setting_key',
    'label',
    'amount',
    'revised_at',
    'revision_note',
])]
class GozaPricingSetting extends Model
{
    /** @use HasFactory<GozaPricingSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'revised_at' => 'date',
        ];
    }
}
