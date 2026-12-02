<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProvisionProductionAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_command_creates_an_active_admin_without_exposing_password(): void
    {
        $this->configureProvisioning('production');

        $this->artisan('rotikita:provision-admin')
            ->expectsOutputToContain('berhasil dibuat')
            ->doesntExpectOutputToContain('RotiKita-Production-2026!Secret')
            ->assertExitCode(0);

        $admin = User::query()->where('email', 'admin@rotikita.test')->firstOrFail();

        $this->assertSame('Production Admin', $admin->name);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('RotiKita-Production-2026!Secret', $admin->password));
        $this->assertNotSame('RotiKita-Production-2026!Secret', $admin->getRawOriginal('password'));
    }

    public function test_command_refuses_non_production_environment(): void
    {
        $this->configureProvisioning('testing');

        $this->artisan('rotikita:provision-admin')
            ->expectsOutputToContain('APP_ENV=production')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_does_not_change_or_duplicate_an_existing_active_admin(): void
    {
        $this->configureProvisioning('production');
        $admin = User::factory()->create([
            'name' => 'Existing Admin',
            'email' => 'admin@rotikita.test',
            'role' => 'admin',
            'is_active' => true,
            'password' => 'existing-password',
        ]);
        $originalPasswordHash = $admin->getRawOriginal('password');

        $this->artisan('rotikita:provision-admin')
            ->expectsOutputToContain('sudah ada')
            ->assertExitCode(0);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Existing Admin', $admin->fresh()->name);
        $this->assertSame($originalPasswordHash, $admin->fresh()->getRawOriginal('password'));
    }

    public function test_command_does_not_overwrite_a_non_admin_email_collision(): void
    {
        $this->configureProvisioning('production');
        $customer = User::factory()->create([
            'name' => 'Existing Customer',
            'email' => 'admin@rotikita.test',
            'role' => 'customer',
            'is_active' => true,
        ]);
        $originalPasswordHash = $customer->getRawOriginal('password');

        $this->artisan('rotikita:provision-admin')
            ->expectsOutputToContain('akun non-admin')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Existing Customer', $customer->fresh()->name);
        $this->assertSame($originalPasswordHash, $customer->fresh()->getRawOriginal('password'));
    }

    public function test_command_does_not_reactivate_an_existing_inactive_admin(): void
    {
        $this->configureProvisioning('production');
        $admin = User::factory()->create([
            'email' => 'admin@rotikita.test',
            'role' => 'admin',
            'is_active' => false,
        ]);

        $this->artisan('rotikita:provision-admin')
            ->expectsOutputToContain('tidak aktif')
            ->assertExitCode(1);

        $this->assertFalse($admin->fresh()->is_active);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_command_rejects_a_short_password_without_creating_an_account(): void
    {
        $this->configureProvisioning('production');
        config(['rotikita.production_admin.password' => 'too-short']);

        $this->artisan('rotikita:provision-admin')
            ->expectsOutputToContain('minimal 16 karakter')
            ->doesntExpectOutputToContain('too-short')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    private function configureProvisioning(string $environment): void
    {
        $this->app->detectEnvironment(fn (): string => $environment);

        config([
            'rotikita.production_admin.name' => 'Production Admin',
            'rotikita.production_admin.email' => 'admin@rotikita.test',
            'rotikita.production_admin.password' => 'RotiKita-Production-2026!Secret',
        ]);
    }
}
