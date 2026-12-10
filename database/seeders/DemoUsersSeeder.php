<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('demo.enabled')) {
            throw new RuntimeException(
                'Demo account seeding is disabled.'
            );
        }

        if (config('demo.admin.email') ===
            config('demo.user.email')) {
            throw new RuntimeException(
                'Admin and user emails must be different.'
            );
        }

        DB::transaction(function (): void {
            $this->createAccount(
                name: 'Demo Administrator',
                email: (string) config('demo.admin.email'),
                password: (string) config('demo.admin.password'),
                role: UserRole::ADMIN
            );

            $this->createAccount(
                name: 'Demo User',
                email: (string) config('demo.user.email'),
                password: (string) config('demo.user.password'),
                role: UserRole::USER
            );
        });
    }

    private function createAccount(
        string $name,
        string $email,
        string $password,
        UserRole $role
    ): void {
        $email = strtolower(trim($email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'Invalid demo account email.'
            );
        }

        if (strlen($password) < 12) {
            throw new RuntimeException(
                'Demo passwords must contain at least 12 characters.'
            );
        }

        $existing = User::where('email', $email)->first();

        if ($existing) {
            if ($existing->role !== $role) {
                throw new RuntimeException(
                    'Existing account has a different role.'
                );
            }

            return;
        }

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $user->role = $role;
        $user->email_verified_at = now();

        $user->save();
    }
}