<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Player;

class PlayerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $players = require '/var/www/seed-data/Players.php';

        foreach ($players as $playerData){
            $user = User::where(
                'email',
                $playerData['email']
            )->firstOrFail();

            Player::updateOrCreate(
                ['user_id' => $user->id],
                ['name' => $playerData['name']]
            );
        }
    }
}