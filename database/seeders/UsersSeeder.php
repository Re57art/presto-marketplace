<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('demo.accounts') as $role => $account) {
            $user = User::firstOrNew(['email' => $account['email']]);

            $user->forceFill([
                'name' => $account['name'],
                // senza password nel .env l'account resta inaccessibile invece di avere una password nota
                'password' => $account['password'] ?: Str::password(32),
                'is_revisor' => $account['is_revisor'] ?? false,
                'is_admin' => $account['is_admin'] ?? false,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
        }
    }
}
