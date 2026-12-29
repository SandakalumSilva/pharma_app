<?php

namespace Tests\Feature;

use App\Models\Branch;
use Database\Seeders\BranchSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_seeder_creates_five_usa_branches_with_valid_attributes(): void
    {
        $this->seed(BranchSeeder::class);

        $this->assertSame(5, Branch::count());

        $expected = [
            'US-NY-001' => ['PharmaCare New York', 'New York', '2125550142', 'NY 10001'],
            'US-CA-002' => ['PharmaCare Los Angeles', 'Los Angeles', '2135550188', 'CA 90012'],
            'US-IL-003' => ['PharmaCare Chicago', 'Chicago', '3125550165', 'IL 60601'],
            'US-TX-004' => ['PharmaCare Houston', 'Houston', '7135550139', 'TX 77002'],
            'US-FL-005' => ['PharmaCare Miami', 'Miami', '3055550174', 'FL 33131'],
        ];

        foreach ($expected as $code => [$name, $city, $phone, $stateZip]) {
            $branch = Branch::where('code', $code)->firstOrFail();

            $this->assertSame($name, $branch->name);
            $this->assertSame($city, $branch->city);
            $this->assertSame($phone, $branch->phone);
            $this->assertTrue($branch->is_active);
            $this->assertNotEmpty($branch->email);
            $this->assertStringContainsString($stateZip, $branch->address);
        }
    }

    public function test_branch_seeder_is_idempotent_and_preserves_existing_branches(): void
    {
        Branch::create([
            'name' => 'Custom Pharmacy',
            'code' => 'US-NY-001',
            'phone' => '2125559999',
            'city' => 'New York',
            'is_active' => false,
        ]);

        $this->seed(BranchSeeder::class);
        $this->seed(BranchSeeder::class);

        $this->assertSame(5, Branch::count());
        $this->assertDatabaseHas('branches', [
            'code' => 'US-NY-001',
            'name' => 'Custom Pharmacy',
            'phone' => '2125559999',
            'is_active' => false,
        ]);
    }

    public function test_branch_factory_usa_state_generates_valid_branch_attributes(): void
    {
        $branch = Branch::factory()->usa()->make();

        $this->assertSame(10, strlen($branch->phone));
        $this->assertTrue(ctype_digit($branch->phone));
        $this->assertTrue($branch->is_active);
        $this->assertNotEmpty($branch->name);
        $this->assertNotEmpty($branch->code);
        $this->assertNotEmpty($branch->address);
        $this->assertNotEmpty($branch->city);
        $this->assertNotEmpty($branch->email);
    }

    public function test_database_seeder_seeds_branches_alongside_permissions_and_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Branch::count());
        $this->assertDatabaseHas('users', ['email' => 'admin@pharma.com']);
        $this->assertDatabaseHas('permissions', ['name' => 'branches.view', 'guard_name' => 'web']);
    }
}
