<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates one staff and one demo customer account (only if missing).
 * Password comes from SEED_PASSWORD, defaulting to a demo value: CHANGE IT before real use.
 */
class UserSeeder extends Seeder
{
    public function run()
    {
        $password = env('SEED_PASSWORD', 'ChangeMe123!');

        foreach ([
            ['Stock Manager', 'staff@sitestock.test', 'staff'],
            ['Demo Customer', 'customer@sitestock.test', 'customer'],
        ] as [$name, $email, $role]) {
            if (User::where('email', $email)->exists()) {
                continue;
            }

            $user = new User(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
            $user->role = $role; // role is not mass-assignable on purpose
            $user->save();
        }
    }
}
