<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = require '/var/www/seed-data/Users.php';

        foreach ($users as $userData){
            User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'wallet' => $userData['wallet'],
                    'password' => $userData['password'],
                    'register_date' => $userData['register_date'],
                ]
            );
        }
    }
}