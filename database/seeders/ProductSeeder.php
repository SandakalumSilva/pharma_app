<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Ten realistic pharmacy demonstration products keyed by stable unique SKUs.
     *
     * @var list<array{name:string, generic_name:string, brand_name:string, sku:string, barcode:string, category:string, unit:?string, prescription_required:bool, reorder_level:float}>
     */
    private const PRODUCTS = [
        [
            'name' => 'Paracetamol 500mg',
            'generic_name' => 'Paracetamol',
            'brand_name' => 'Panadol',
            'sku' => 'PCM-500',
            'barcode' => '8901001000011',
            'category' => 'Analgesics',
            'unit' => 'Tablet',
            'prescription_required' => false,
            'reorder_level' => 50,
        ],
        [
            'name' => 'Amoxicillin 500mg',
            'generic_name' => 'Amoxicillin',
            'brand_name' => 'Amoxil',
            'sku' => 'AMX-500',
            'barcode' => '8901001000028',
            'category' => 'Antibiotics',
            'unit' => 'Capsule',
            'prescription_required' => true,
            'reorder_level' => 30,
        ],
        [
            'name' => 'Cetirizine 10mg',
            'generic_name' => 'Cetirizine',
            'brand_name' => 'Zyrtec',
            'sku' => 'CTZ-010',
            'barcode' => '8901001000035',
            'category' => 'Antihistamines',
            'unit' => 'Tablet',
            'prescription_required' => false,
            'reorder_level' => 40,
        ],
        [
            'name' => 'Omeprazole 20mg',
            'generic_name' => 'Omeprazole',
            'brand_name' => 'Prilosec',
            'sku' => 'OMP-020',
            'barcode' => '8901001000042',
            'category' => 'Gastrointestinal',
            'unit' => 'Capsule',
            'prescription_required' => true,
            'reorder_level' => 25,
        ],
        [
            'name' => 'Metformin 500mg',
            'generic_name' => 'Metformin',
            'brand_name' => 'Glucophage',
            'sku' => 'MTF-500',
            'barcode' => '8901001000059',
            'category' => 'Antidiabetics',
            'unit' => 'Tablet',
            'prescription_required' => true,
            'reorder_level' => 30,
        ],
        [
            'name' => 'Ibuprofen 400mg',
            'generic_name' => 'Ibuprofen',
            'brand_name' => 'Brufen',
            'sku' => 'IBU-400',
            'barcode' => '8901001000066',
            'category' => 'Analgesics',
            'unit' => 'Tablet',
            'prescription_required' => false,
            'reorder_level' => 40,
        ],
        [
            'name' => 'Vitamin C 500mg',
            'generic_name' => 'Ascorbic Acid',
            'brand_name' => 'Redoxon',
            'sku' => 'VTC-500',
            'barcode' => '8901001000073',
            'category' => 'Vitamins & Supplements',
            'unit' => 'Tablet',
            'prescription_required' => false,
            'reorder_level' => 35,
        ],
        [
            'name' => 'Azithromycin 500mg',
            'generic_name' => 'Azithromycin',
            'brand_name' => 'Zithromax',
            'sku' => 'AZI-500',
            'barcode' => '8901001000080',
            'category' => 'Antibiotics',
            'unit' => 'Tablet',
            'prescription_required' => true,
            'reorder_level' => 20,
        ],
        [
            'name' => 'Amlodipine 5mg',
            'generic_name' => 'Amlodipine',
            'brand_name' => 'Norvasc',
            'sku' => 'AML-005',
            'barcode' => '8901001000097',
            'category' => 'Cardiovascular',
            'unit' => 'Tablet',
            'prescription_required' => true,
            'reorder_level' => 25,
        ],
        [
            'name' => 'ORS Sachet',
            'generic_name' => 'Oral Rehydration Salts',
            'brand_name' => 'Electral',
            'sku' => 'ORS-001',
            'barcode' => '8901001000103',
            'category' => 'Gastrointestinal',
            'unit' => null,
            'prescription_required' => false,
            'reorder_level' => 60,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([UnitSeeder::class, CategorySeeder::class]);

        $categories = Category::query()->pluck('id', 'name');
        $units = Unit::query()->pluck('id', 'name');

        foreach (self::PRODUCTS as $item) {
            $barcode = $item['barcode'];

            if (Product::query()->where('barcode', $barcode)->where('sku', '!=', $item['sku'])->exists()) {
                $barcode = null;
            }

            Product::query()->firstOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $categories[$item['category']] ?? null,
                    'unit_id' => $item['unit'] !== null ? ($units[$item['unit']] ?? null) : null,
                    'name' => $item['name'],
                    'generic_name' => $item['generic_name'],
                    'brand_name' => $item['brand_name'],
                    'barcode' => $barcode,
                    'prescription_required' => $item['prescription_required'],
                    'reorder_level' => $item['reorder_level'],
                    'is_active' => true,
                ],
            );
        }
    }
}
