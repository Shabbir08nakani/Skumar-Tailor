<?php

namespace App\Console\Commands\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create-super-admin
                            {--name= : Super Admin display name}
                            {--email= : Super Admin email address}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Securely provision the initial Super Admin';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $existing = User::role('Super Admin')->exists();

        if ($existing) {
            $this->error('A Super Admin already exists. Refusing duplicate initial provisioning.');
            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Super Admin name');
        $email = $this->option('email') ?: $this->ask('Super Admin email');
        $password = $this->secret('Super Admin password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        app(RolePermissionSeeder::class)->run();

        if (User::role('Super Admin')->exists()) {
            $this->error('A Super Admin was created while provisioning was in progress. Refusing duplicate.');
            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
        $admin->syncRoles(['Super Admin']);

        $this->info("Super Admin {$admin->email} created successfully.");
        return self::SUCCESS;
    }
}
