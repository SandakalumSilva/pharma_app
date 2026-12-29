<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Interfaces\UserInterface;
use App\Interfaces\UserServiceInterface;
use App\Models\Branch;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserBindingTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_repository_and_service_interfaces_resolve_to_their_implementations(): void
    {
        $this->assertInstanceOf(UserRepository::class, app(UserInterface::class));
        $this->assertInstanceOf(UserService::class, app(UserServiceInterface::class));
        $this->assertInstanceOf(UserController::class, app(UserController::class));
    }

    public function test_user_page_and_datatables_endpoint_render_with_branch_relationships(): void
    {
        $user = User::factory()->create();
        $branch = Branch::create([
            'name' => 'Central Pharmacy',
            'code' => 'BR-001',
            'phone' => '0300123456',
            'city' => 'Lahore',
            'is_active' => true,
        ]);
        $user->branches()->sync([$branch->id => ['is_default' => true]]);

        $this->actingAs($user)
            ->get(route('user.all'))
            ->assertOk()
            ->assertSee('userTable');

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('user.all'))
            ->assertOk()
            ->assertJsonStructure([
                'draw',
                'recordsTotal',
                'recordsFiltered',
                'data',
            ]);

        $this->assertStringContainsString('Central Pharmacy', $response->json('data.0.branches'));
        $this->assertStringNotContainsString('(Default)', $response->json('data.0.branches'));
    }
}
