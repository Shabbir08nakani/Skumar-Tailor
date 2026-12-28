<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'Old-Password-12!';

    private const NEW = 'New-Password-34!';

    public function test_an_admin_changes_their_own_password_and_stays_signed_in(): void
    {
        $admin = User::factory()->create(['password' => self::OLD]);
        $this->withHeader('Referer', 'http://127.0.0.1:5173')
            ->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => self::OLD])->assertOk();
        $change = fn (string $current, string $new) => $this->postJson('/api/v1/auth/password',
            ['current_password' => $current, 'password' => $new, 'password_confirmation' => $new]);

        $change('wrong', self::NEW)->assertJsonValidationErrors('current_password');
        $change(self::OLD, 'short')->assertJsonValidationErrors('password');
        $change(self::OLD, self::OLD)->assertJsonValidationErrors('password');
        $change(self::OLD, self::NEW)->assertNoContent();

        $this->assertTrue(Hash::check(self::NEW, $admin->fresh()->password));
        $this->getJson('/api/v1/auth/me')->assertOk();
        $this->assertNull(AuditLog::where('action', 'admin.password_changed')->sole()->details);
    }

    public function test_a_forgotten_password_is_reset_from_the_server(): void
    {
        $admin = User::factory()->create(['password' => self::OLD]);

        $this->artisan('admin:reset-password', ['email' => 'nobody@example.com'])->assertFailed();
        $this->artisan('admin:reset-password', ['email' => $admin->email])
            ->expectsQuestion('New password', self::NEW)
            ->expectsQuestion('Type it again', 'something else')
            ->assertFailed();
        $this->artisan('admin:reset-password', ['email' => $admin->email])
            ->expectsQuestion('New password', self::NEW)
            ->expectsQuestion('Type it again', self::NEW)
            ->assertSuccessful();

        $this->assertTrue(Hash::check(self::NEW, $admin->fresh()->password));
        $this->assertSame('admin.password_reset', AuditLog::sole()->action);
    }
}
