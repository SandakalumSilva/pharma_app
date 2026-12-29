<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Five USA branches seeded through the BranchFactory.
     *
     * @var list<array<string, mixed>>
     */
    private const USA_BRANCHES = [
        [
            'name' => 'PharmaCare New York',
            'code' => 'US-NY-001',
            'phone' => '2125550142',
            'city' => 'New York',
            'address' => '350 Fifth Avenue, New York, NY 10001',
        ],
        [
            'name' => 'PharmaCare Los Angeles',
            'code' => 'US-CA-002',
            'phone' => '2135550188',
            'city' => 'Los Angeles',
            'address' => '1200 S Figueroa Street, Los Angeles, CA 90012',
        ],
        [
            'name' => 'PharmaCare Chicago',
            'code' => 'US-IL-003',
            'phone' => '3125550165',
            'city' => 'Chicago',
            'address' => '200 N Michigan Avenue, Chicago, IL 60601',
        ],
        [
            'name' => 'PharmaCare Houston',
            'code' => 'US-TX-004',
            'phone' => '7135550139',
            'city' => 'Houston',
            'address' => '1200 Smith Street, Houston, TX 77002',
        ],
        [
            'name' => 'PharmaCare Miami',
            'code' => 'US-FL-005',
            'phone' => '3055550174',
            'city' => 'Miami',
            'address' => '100 S Biscayne Boulevard, Miami, FL 33131',
        ],
    ];

    /**
     * Seed five USA-based pharmacy branches idempotently.
     */
    public function run(): void
    {
        foreach (self::USA_BRANCHES as $branch) {
            $attributes = Branch::factory()->usa()->raw($branch);

            Branch::firstOrCreate(['code' => $attributes['code']], $attributes);
        }
    }
}
