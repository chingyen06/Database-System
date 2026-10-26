<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Player;
use App\Models\Cart;

class CartSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void{
        $carts = require '/var/www/seed-data/Carts.php';

        foreach ($carts as $cartData){
            $user = User::where(
                'email',
                $cartData['email']
            )->firstOrFail();

            $player = Player::where(
                'user_id',
                $user->id
            )->firstOrFail();

            Cart::updateOrCreate(
                ['player_id' => $player->user_id],
                []
            );
        }
    }
}