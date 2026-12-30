<?php

namespace Tests\Feature;

use App\Http\Controllers\SettingController;
use App\Interfaces\SettingInterface;
use App\Models\Setting;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\SettingService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed([PermissionSeeder::class, RoleSeeder::class]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->withHeader('Accept', 'application/json');
    }

    public function test_setting_repository_and_service_resolve_correctly(): void
    {
        $this->assertInstanceOf(SettingRepository::class, app(SettingInterface::class));
        $this->assertInstanceOf(SettingService::class, app(SettingService::class));
        $this->assertInstanceOf(SettingController::class, app(SettingController::class));
    }

    public function test_default_settings_are_initialized_once_and_cached(): void
    {
        $this->assertSame(0, Setting::query()->count());

        $service = app(SettingService::class);
        $first = $service->getSettings();
        $second = $service->getSettings();

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $first->id);
        $this->assertSame('PharmaCare', $first->pharmacy_name);
        $this->assertSame('USD', $first->currency_code);
        $this->assertSame('$', $first->currency_symbol);
        $this->assertSame(1, Setting::query()->count());
        $this->assertTrue(Cache::has(SettingService::CACHE_KEY));

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'settings',
            'event' => 'created',
            'description' => 'Pharmacy settings created.',
        ]);
    }

    public function test_administrator_can_view_and_update_settings_over_ajax(): void
    {
        $admin = $this->userWithPermissions(['settings.view', 'settings.edit']);

        $this->actingAs($admin)->get(route('settings.index'))
            ->assertOk()
            ->assertSee('General Settings')
            ->assertSee('Edit Settings')
            ->assertSee('PharmaCare')
            ->assertSee('US Dollar (USD - $)')
            ->assertSee('Sri Lankan Rupee (LKR - Rs)');

        $payload = [
            'pharmacy_name' => '  City Care Pharmacy  ',
            'currency_code' => 'lkr',
            'currency_symbol' => 'Rs',
        ];

        $this->actingAs($admin)->put(route('settings.update'), $payload)
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Settings updated successfully!')
            ->assertJsonPath('data.pharmacy_name', 'City Care Pharmacy')
            ->assertJsonPath('data.currency_code', 'LKR')
            ->assertJsonPath('data.currency_symbol', 'Rs')
            ->assertJsonPath('data.currency_name', 'Sri Lankan Rupee');

        $this->assertSame(1, Setting::query()->count());
        $this->assertSame('City Care Pharmacy', app(SettingService::class)->getSettings()->pharmacy_name);
        $this->assertSame('Rs1,250.50', app(SettingService::class)->formatCurrency(1250.5));

        $this->actingAs($admin)->get(route('settings.index'))
            ->assertOk()
            ->assertSee('City Care Pharmacy')
            ->assertSee('LKR')
            ->assertSee('Rs');
    }

    public function test_currency_symbol_must_match_selected_currency_and_inputs_are_validated(): void
    {
        $admin = $this->userWithPermissions(['settings.view', 'settings.edit']);

        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => str_repeat('a', 151),
            'currency_code' => 'XXX',
            'currency_symbol' => '!',
        ])->assertStatus(422)->assertJsonValidationErrors([
            'pharmacy_name',
            'currency_code',
        ]);

        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => 'City Care',
            'currency_code' => 'EUR',
            'currency_symbol' => '$',
        ])->assertStatus(422)->assertJsonValidationErrors(['currency_symbol']);
    }

    public function test_logo_can_be_uploaded_replaced_and_removed(): void
    {
        $admin = $this->userWithPermissions(['settings.view', 'settings.edit']);

        $firstLogo = $this->logoImage('first-logo.png');
        $firstResponse = $this->actingAs($admin)
            ->put(route('settings.update'), [
                'pharmacy_name' => 'City Care',
                'currency_code' => 'USD',
                'currency_symbol' => '$',
                'pharmacy_logo' => $firstLogo,
            ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $firstPath = $firstResponse->json('data.pharmacy_logo');
        $this->assertStringStartsWith('settings/', $firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $secondLogo = $this->logoImage('second-logo.jpg');
        $secondResponse = $this->actingAs($admin)
            ->put(route('settings.update'), [
                'pharmacy_name' => 'City Care',
                'currency_code' => 'USD',
                'currency_symbol' => '$',
                'pharmacy_logo' => $secondLogo,
            ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $secondPath = $secondResponse->json('data.pharmacy_logo');
        Storage::disk('public')->assertExists($secondPath);
        Storage::disk('public')->assertMissing($firstPath);

        $this->actingAs($admin)->get(route('settings.index'))
            ->assertOk()
            ->assertSee($secondPath);

        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => 'City Care',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'remove_logo' => '1',
        ])->assertOk()->assertJsonPath('data.pharmacy_logo', null);

        Storage::disk('public')->assertMissing($secondPath);
        $this->assertNull(app(SettingService::class)->getSettings()->logo_url);
    }

    public function test_invalid_logo_upload_is_rejected(): void
    {
        $admin = $this->userWithPermissions(['settings.view', 'settings.edit']);

        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => 'City Care',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'pharmacy_logo' => UploadedFile::fake()->create('document.txt', 100, 'text/plain'),
        ])->assertStatus(422)->assertJsonValidationErrors(['pharmacy_logo']);

        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => 'City Care',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'pharmacy_logo' => UploadedFile::fake()->image('huge.png')->size(2049),
        ])->assertStatus(422)->assertJsonValidationErrors(['pharmacy_logo']);
    }

    public function test_failed_database_update_preserves_old_logo_and_cleans_up_new_file(): void
    {
        $admin = $this->userWithPermissions(['settings.view', 'settings.edit']);
        $oldPath = 'settings/old-logo.png';
        Storage::disk('public')->put($oldPath, 'old-image-content');

        $current = Setting::query()->create([
            'pharmacy_name' => 'Original Pharmacy',
            'pharmacy_logo' => $oldPath,
            'currency_code' => 'USD',
            'currency_symbol' => '$',
        ]);
        Cache::forget(SettingService::CACHE_KEY);

        $this->mock(SettingInterface::class, function (MockInterface $mock) use ($current): void {
            $mock->shouldReceive('getSettings')->andReturn($current);
            $mock->shouldReceive('updateSettings')->once()->andThrow(new RuntimeException('Database unavailable'));
        });

        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => 'Updated Pharmacy',
            'currency_code' => 'EUR',
            'currency_symbol' => '€',
            'pharmacy_logo' => $this->logoImage('new-logo.png'),
        ])->assertStatus(500)->assertJsonPath('status', false);

        $this->assertSame($oldPath, $current->fresh()->pharmacy_logo);
        Storage::disk('public')->assertExists($oldPath);
        $this->assertCount(1, Storage::disk('public')->files('settings'));
    }

    public function test_settings_changes_are_recorded_in_activity_log_without_duplicate_entries(): void
    {
        $admin = $this->userWithPermissions(['settings.view', 'settings.edit']);

        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => 'City Care',
            'currency_code' => 'GBP',
            'currency_symbol' => '£',
            'pharmacy_logo' => $this->logoImage('logo.png'),
        ])->assertOk();

        $logs = Activity::query()->where('log_name', 'settings')->orderBy('id')->get();

        $this->assertCount(4, $logs);
        $descriptions = $logs->pluck('description')->all();
        $this->assertContains('Pharmacy settings created.', $descriptions);
        $this->assertContains('Pharmacy settings updated.', $descriptions);
        $this->assertContains('Pharmacy currency changed from USD to GBP.', $descriptions);
        $this->assertContains('Pharmacy logo updated.', $descriptions);

        $this->assertTrue($logs->every(fn (Activity $activity): bool => $activity->causer_id === $admin->id));
        $this->assertStringNotContainsString('base64', $logs->toJson());

        // Submitting identical values creates no duplicate activity records.
        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => 'City Care',
            'currency_code' => 'GBP',
            'currency_symbol' => '£',
        ])->assertOk();

        $this->assertSame(4, Activity::query()->where('log_name', 'settings')->count());
    }

    public function test_settings_routes_require_permissions_and_return_403_for_ajax(): void
    {
        $unauthorized = User::factory()->create();
        $payload = [
            'pharmacy_name' => 'City Care',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
        ];

        $this->actingAs($unauthorized)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($unauthorized)->put(route('settings.update'), $payload)->assertForbidden();

        $viewer = $this->userWithPermissions(['settings.view']);
        $this->actingAs($viewer)->get(route('settings.index'))->assertOk();
        $this->actingAs($viewer)->put(route('settings.update'), $payload)->assertForbidden();
    }

    public function test_settings_are_shared_globally_with_views_and_activity_log_ui(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $admin->givePermissionTo(['settings.view', 'settings.edit']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $manager = User::factory()->create();

        $this->actingAs($admin)->put(route('settings.update'), [
            'pharmacy_name' => 'Global Pharmacy',
            'currency_code' => 'AUD',
            'currency_symbol' => 'A$',
            'pharmacy_logo' => $this->logoImage('global.png'),
        ])->assertOk();

        $this->actingAs($admin)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Global Pharmacy')
            ->assertSee('settings/');

        $adminLogs = $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk()
            ->json('data');

        $settingsLogs = collect($adminLogs)->filter(
            fn (array $row): bool => str_contains($row['description'], 'Pharmacy '),
        );
        $this->assertGreaterThan(0, $settingsLogs->count());
        foreach ($settingsLogs as $row) {
            $this->assertStringContainsString('Global', $row['branch']);
        }

        $managerLogs = $this->actingAs($manager)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('activitylog.data'))
            ->assertOk()
            ->json('data');

        $this->assertSame([], $managerLogs);
    }

    public function test_database_enforces_single_global_settings_record(): void
    {
        app(SettingService::class)->getSettings();

        $this->expectException(RuntimeException::class);

        DB::transaction(function (): void {
            Setting::create([
                'pharmacy_name' => 'Duplicate Pharmacy',
                'currency_code' => 'USD',
                'currency_symbol' => '$',
            ]);
        });
    }

    private function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function logoImage(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 120, 120);
    }
}
