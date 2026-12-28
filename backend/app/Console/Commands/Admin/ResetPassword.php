<?php

namespace App\Console\Commands\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Recovery for a forgotten password. It needs access to the server, so there is no web version. */
class ResetPassword extends Command
{
    protected $signature = 'admin:reset-password {email : Email of the admin}';

    protected $description = 'Set a new password for an admin who has forgotten theirs';

    public function handle(): int
    {
        $admin = User::where('email', $this->argument('email'))->first();

        if (! $admin) {
            $this->error('No admin has that email address.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'password' => $this->secret('New password'),
            'password_confirmation' => $this->secret('Type it again'),
        ], ['password' => ['required', 'confirmed', Password::defaults()]]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin->update(['password' => $validator->validated()['password']]);
        AuditLog::record('admin.password_reset', $admin->id);
        $this->info("Password changed for {$admin->email}.");

        if (! $admin->is_active) {
            $this->warn('This account is deactivated, so it still cannot sign in.');
        }

        return self::SUCCESS;
    }
}
