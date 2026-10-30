<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Player;
use App\Models\Order;
use App\Models\Game;
use RuntimeException;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $orders = require '/var/www/seed-data/Orders.php';

        if(empty($orders)){
            return;
        }

        DB::transaction(function () use ($orders) 
        {
            $orderIdsBySeedKey = [];

            foreach ($orders as $orderData)
            {
                if(empty($orderData['seed_key'])){
                    throw new RuntimeException(
                        'Every order must have a seed_key.'
                    );
                }

                if(isset($orderIdsBySeedKey[$orderData['seed_key']])){
                    throw new RuntimeException(
                        'Duplicate seed_key: ' . $orderData['seed_key']
                    );
                }

                $user = User::where(
                    'email',
                    $orderData['email']
                )->firstOrFail();

                $player = Player::where(
                    'user_id',
                    $user->id
                )->firstOrFail();

                $order = Order::create([
                    'player_id' => $player->user_id,
                    'datetime' => $orderData['datetime'] ?? now(),
                ]);

                $orderIdsBySeedKey[$orderData['seed_key']] = $order->id;
            }

            foreach ($orders as $orderData){
                $orderId = $orderIdsBySeedKey[$orderData['seed_key']];
                $items = $orderData['items'] ?? [];

                $rows = [];

                foreach ($items as $index => $itemData){
                    $game = Game::where(
                        'name',
                        $itemData['game']
                    )->first();

                    if(!$game){
                        throw new RuntimeException(
                            'Game not found: ' . $itemData['game']
                        );
                    }

                    $rows[] = [
                        'order_id' => $orderId,
                        'item_no' => $index + 1,
                        'game_id' => $game->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if(!empty($rows)){
                    DB::table('order_items')->insert($rows);
                }
            }
        });
    }
}