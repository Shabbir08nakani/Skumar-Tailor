<?php

namespace Database\Seeders;

use App\Models\MeasurementField;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Provisional fields until the shop supplies its list. Never overwrites later edits. */
class MeasurementFieldSeeder extends Seeder
{
    private const FIELDS = [
        'shirt' => ['Length', 'Chest', 'Waist', 'Shoulder', 'Sleeve length', 'Neck', 'Armhole', 'Cuff'],
        'trouser' => ['Length', 'Waist', 'Hip', 'Thigh', 'Knee', 'Bottom', 'Crotch'],
    ];

    public function run(): void
    {
        foreach (self::FIELDS as $category => $labels) {
            foreach ($labels as $index => $label) {
                MeasurementField::firstOrCreate(
                    ['code' => Str::slug("$category $label", '_')],
                    ['category' => $category, 'label' => $label, 'data_type' => 'decimal', 'unit' => 'inch', 'sort_order' => $index + 1],
                );
            }
        }
    }
}
