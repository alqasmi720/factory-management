<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_creates_ceo_owner_and_does_not_reset_an_existing_password(): void
    {
        $password = Str::random(24);
        config(['app.ceo_admin_password' => $password]);

        app(AdminSeeder::class)->run();

        $user = User::where('email', 'ceo@venombrake.com')->firstOrFail();
        $this->assertSame('CEO', $user->name);
        $this->assertSame('Administrator / Owner', $user->role);
        $this->assertSame(1, (int) $user->active);
        $this->assertTrue(Hash::check($password, $user->password));

        $storedPassword = $user->password;
        config(['app.ceo_admin_password' => Str::random(24)]);
        app(AdminSeeder::class)->run();

        $this->assertSame($storedPassword, $user->fresh()->password);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_seeder_requires_a_configured_password_for_a_new_account(): void
    {
        config(['app.ceo_admin_password' => null]);
        $this->expectException(RuntimeException::class);

        app(AdminSeeder::class)->run();
    }
}
