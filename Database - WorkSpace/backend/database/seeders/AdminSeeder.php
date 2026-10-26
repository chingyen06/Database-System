<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Admin;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admins = require '/var/www/seed-data/Admins.php';

        foreach ($admins as $adminData){
            $user = User::where(
                'email',
                $adminData['email']
            )->firstOrFail();

            Admin::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $adminData['name'],
                    'level' => $adminData['level'],
                ]
            );
        }
    }
}