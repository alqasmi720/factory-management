<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Ensure an administrator user exists and is authenticated for all tests
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Owner',
                'role' => 'Administrator / Owner',
                'active' => true,
                'password' => Hash::make('password123'),
            ]
        );
        $this->actingAs($admin);
    }
}
