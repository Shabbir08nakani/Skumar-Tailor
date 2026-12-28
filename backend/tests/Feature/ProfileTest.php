<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_edit_their_own_details_but_not_their_access(): void
    {
        $admin = User::factory()->create(['password' => 'Old-Password-12!']);
        User::factory()->create(['email' => 'taken@example.com']);
        $this->withHeader('Referer', 'http://127.0.0.1:5173')
            ->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => 'Old-Password-12!'])->assertOk();
        $this->assertNotNull($admin->fresh()->last_login_at);
        $save = fn (array $data) => $this->patchJson('/api/v1/auth/profile', ['name' => 'New Name', 'email' => $admin->email, ...$data]);

        $save(['phone' => '+91 98123 45678', 'is_active' => false, 'role' => 'Super Admin'])
            ->assertOk()->assertJsonPath('data.phone', '9812345678')->assertJsonPath('data.roles', []);
        $this->assertTrue($admin->fresh()->is_active);
        $save(['phone' => '123'])->assertJsonValidationErrors('phone');
        $save(['email' => 'new@example.com'])->assertJsonValidationErrors('current_password');
        $save(['email' => 'taken@example.com', 'current_password' => 'Old-Password-12!'])->assertJsonValidationErrors('email');
        $save(['email' => 'new@example.com', 'current_password' => 'Old-Password-12!'])->assertOk();
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.email', 'new@example.com');
    }
}
