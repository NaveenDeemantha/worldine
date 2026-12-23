<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'naveen.de@hoomansdigital.com';

        if (User::where('email', $email)->exists()) {
            return;
        }

        $user = new User();
        $user->name = 'Hoomans';
        $user->email = $email;
        $user->password = Hash::make('password@123');
        $user->email_verified_at = now();
        $user->save();
    }
}
