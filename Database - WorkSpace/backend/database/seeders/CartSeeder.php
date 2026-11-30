<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\Game;
use App\Models\Library;
use App\Models\User;
use Illuminate\Database\Seeder;

class CartSeeder extends Seeder
{
    public function run(): void
    {
        $carts = require '/var/www/seed-data/Carts.php';

        foreach ($carts as $cartData) {
            $user = User::where('email', $cartData['email'])->firstOrFail();
            $playerId = $user->player()->firstOrFail()->user_id;
            $cart = Cart::firstOrCreate(['player_id' => $playerId]);
            $gameNames = $cartData['games'] ?? [];

            if ($gameNames !== []) {
                $gameIds = array_map(fn (string $name) => Game::where('name', $name)->sole()->id, $gameNames);
                $ownedGameIds = Library::findOrFail($playerId)->games()->pluck('games.id')->all();
                $cart->games()->syncWithoutDetaching(array_diff($gameIds, $ownedGameIds));
            }
        }
    }
}
