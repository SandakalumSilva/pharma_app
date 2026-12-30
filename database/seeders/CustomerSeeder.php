<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class CustomerSeeder extends Seeder
{
    /**
     * Stable email keys used to keep demo customers idempotent across seed runs.
     *
     * @var list<string>
     */
    private const DEMO_EMAILS = [
        'demo.kasun.perera@pharmacare.example',
        'demo.nimal.silva@pharmacare.example',
        'demo.sunil.fernando@pharmacare.example',
        'demo.anura.jayawardena@pharmacare.example',
        'demo.priya.wickramasinghe@pharmacare.example',
        'demo.chaminda.rathnayake@pharmacare.example',
        'demo.malini.desilva@pharmacare.example',
        'demo.ravi.kumaraswamy@pharmacare.example',
        'demo.sujatha.senanayake@pharmacare.example',
        'demo.dinesh.pathirana@pharmacare.example',
    ];

    /**
     * Seed one Walking Customer per branch and ten realistic Faker demo customers.
     */
    public function run(): void
    {
        $branches = Branch::query()->orderBy('id')->get();

        if ($branches->isEmpty()) {
            Log::warning('CustomerSeeder skipped: no branches exist. Run BranchSeeder first.');

            return;
        }

        foreach ($branches as $branch) {
            Customer::query()->firstOrCreate(
                [
                    'branch_id' => $branch->id,
                    'name' => Customer::WALKING_CUSTOMER_NAME,
                ],
                [
                    'is_active' => true,
                ]
            );
        }

        $faker = fake();
        $cities = ['Colombo', 'Kandy', 'Galle', 'Jaffna', 'Negombo', 'Gampaha', 'Kurunegala'];

        foreach (self::DEMO_EMAILS as $index => $email) {
            /** @var Branch $branch */
            $branch = $branches[$index % $branches->count()];

            Customer::query()->firstOrCreate(
                ['email' => $email],
                [
                    'branch_id' => $branch->id,
                    'name' => $faker->name(),
                    'phone' => sprintf(
                        '%03d%03d%04d',
                        $faker->numberBetween(70, 77),
                        $faker->numberBetween(100, 999),
                        $faker->numberBetween(1000, 9999),
                    ),
                    'date_of_birth' => $faker->dateTimeBetween('-68 years', '-20 years')->format('Y-m-d'),
                    'address' => $faker->streetAddress().', '.$faker->randomElement($cities),
                    'city' => $faker->randomElement($cities),
                    'notes' => $faker->optional(0.5)->sentence(),
                    'is_active' => $index !== 9,
                ]
            );
        }
    }
}
