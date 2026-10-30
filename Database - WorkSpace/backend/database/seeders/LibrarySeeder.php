<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Player;
use App\Models\Library;

class LibrarySeeder extends Seeder
{
    public function run(): void
    {
        $libraries = require '/var/www/seed-data/Libraries.php';

        foreach ($libraries as $libraryData){
            $user = User::where(
                'email',
                $libraryData['email']
            )->firstOrFail();

            $player = Player::where(
                'user_id',
                $user->id
            )->firstOrFail();

            Library::updateOrCreate(
                ['player_id' => $player->user_id],
                []
            );
        }
    }
}