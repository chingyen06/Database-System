<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\Game;
use App\Models\Library;
use App\Models\OperateRecord;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $orders = require '/var/www/seed-data/Orders.php';

        if ($orders === []) {
            return;
        }

        DB::transaction(function () use ($orders): void {
            // 以首次播種的日期回推，重跑時仍可找到同一筆展示訂單。
            $startedAt = OperateRecord::where('log', DatabaseSeeder::DEMO_ACCOUNT_LOG)
                ->oldest('datetime')
                ->firstOrFail()->datetime;

            foreach ($orders as $entry) {
                $user = User::where('email', $entry['email'])->firstOrFail();
                $playerId = $user->player()->firstOrFail()->user_id;
                $datetime = $startedAt->copy()->subDays($entry['days_ago']);
                $gameIds = array_map(fn (string $name) => Game::where('name', $name)->sole()->id, $entry['games']);

                if ($gameIds === []) {
                    throw new RuntimeException("{$entry['email']} 的展示訂單至少要有一款遊戲。");
                }

                $order = Order::firstOrCreate(['player_id' => $playerId, 'datetime' => $datetime]);
                if ($order->wasRecentlyCreated) {
                    foreach ($gameIds as $index => $gameId) {
                        $order->orderItems()->create(['id' => $index + 1, 'game_id' => $gameId]);
                    }
                } elseif ($order->orderItems()->orderBy('id')->pluck('game_id')->all() !== $gameIds) {
                    throw new RuntimeException("訂單 #{$order->id} 已存在，且品項與展示資料不同。");
                }

                Library::findOrFail($playerId)->games()->syncWithoutDetaching($gameIds);
                Cart::findOrFail($playerId)->games()->detach($gameIds);
                $user->operateRecords()->firstOrCreate(
                    ['log' => "【期末展示】已完成訂單 #{$order->id}。"],
                    ['datetime' => $datetime],
                );
            }
        }, 3);
    }
}
