<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Ten real pharmacy-related categories.
     *
     * @var list<array{name:string, description:string, is_active:bool}>
     */
    private const CATEGORIES = [
        [
            'name' => 'Analgesics',
            'description' => 'Pain relief medicines, including mild to strong analgesics.',
            'is_active' => true,
        ],
        [
            'name' => 'Antipyretics',
            'description' => 'Medicines used to reduce fever.',
            'is_active' => true,
        ],
        [
            'name' => 'Antibiotics',
            'description' => 'Medicines used to treat bacterial infections.',
            'is_active' => true,
        ],
        [
            'name' => 'Antihistamines',
            'description' => 'Medicines used to manage allergy and hay fever symptoms.',
            'is_active' => true,
        ],
        [
            'name' => 'Antitussives & Expectorants',
            'description' => 'Cough suppressants and medicines that help clear mucus.',
            'is_active' => true,
        ],
        [
            'name' => 'Gastrointestinal',
            'description' => 'Medicines for acidity, indigestion, nausea, and diarrhea.',
            'is_active' => true,
        ],
        [
            'name' => 'Cardiovascular',
            'description' => 'Medicines for heart and blood pressure management.',
            'is_active' => true,
        ],
        [
            'name' => 'Antidiabetics',
            'description' => 'Medicines used to manage blood glucose levels.',
            'is_active' => true,
        ],
        [
            'name' => 'Vitamins & Supplements',
            'description' => 'Vitamins, minerals, and nutritional supplements.',
            'is_active' => true,
        ],
        [
            'name' => 'Topical & Ointments',
            'description' => 'Creams, gels, ointments, and medicated skin preparations.',
            'is_active' => true,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::CATEGORIES as $category) {
            Category::query()->firstOrCreate(
                ['name' => $category['name']],
                $category,
            );
        }
    }
}
