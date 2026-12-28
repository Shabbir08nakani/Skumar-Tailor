<?php

namespace Database\Seeders;

use App\Models\MeasurementField;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * What is usually needed to stitch a shirt and a pant, until the shop supplies its own list.
 * Fields that already exist are left as they are, so edits are never overwritten.
 */
class MeasurementFieldSeeder extends Seeder
{
    /** Body and garment measurements, in inches, in the order they are taken. */
    private const SIZES = [
        'shirt' => ['Length', 'Shoulder', 'Chest', 'Stomach', 'Waist', 'Hip', 'Sleeve length', 'Bicep', 'Elbow', 'Cuff', 'Neck', 'Armhole', 'Front width', 'Back width'],
        'pant' => ['Length', 'Inseam', 'Waist', 'Hip', 'Thigh', 'Knee', 'Calf', 'Bottom', 'Crotch'],
    ];

    /** Style choices. Other wording can still be typed. */
    private const STYLES = [
        'shirt' => [
            'Fit' => ['Regular', 'Slim', 'Loose'],
            'Sleeve type' => ['Full', 'Half'],
            'Collar style' => ['Regular', 'Button-down', 'Spread', 'Mandarin'],
            'Cuff style' => ['Single button', 'Double button', 'French'],
            'Front placket' => ['Plain', 'Box', 'Hidden'],
            'Pocket' => ['One', 'Two', 'One with flap', 'None'],
            'Back style' => ['Plain', 'Box pleat', 'Side pleats', 'Darts'],
            'Bottom cut' => ['Round', 'Straight'],
        ],
        'pant' => [
            'Fit' => ['Regular', 'Slim', 'Loose'],
            'Pleats' => ['Flat front', 'Single pleat', 'Double pleat'],
            'Side pockets' => ['Slant', 'Straight'],
            'Back pockets' => ['One', 'Two', 'None'],
            'Waistband' => ['Belt loops', 'Side adjusters', 'Elastic'],
            'Bottom finish' => ['Plain', 'Turn-up'],
        ],
    ];

    public function run(): void
    {
        foreach (self::SIZES as $category => $labels) {
            foreach ($labels as $index => $label) {
                $this->add($category, $label, $index + 1, ['data_type' => 'decimal', 'unit' => 'inch']);
            }

            $position = count($labels);

            foreach (self::STYLES[$category] as $label => $suggestions) {
                $this->add($category, $label, ++$position, ['data_type' => 'text', 'suggestions' => $suggestions]);
            }
        }
    }

    private function add(string $category, string $label, int $position, array $attributes): void
    {
        MeasurementField::firstOrCreate(
            ['code' => Str::slug("$category $label", '_')],
            ['category' => $category, 'label' => $label, 'sort_order' => $position, ...$attributes],
        );
    }
}
