<?php

namespace Database\Seeders;

use App\Models\Friend;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class FriendSeeder extends Seeder
{
    public function run(): void
    {
        $pairs = require '/var/www/seed-data/Friends.php';

        $playerIds = User::query()
            ->whereHas('player')
            ->whereIn('email', array_merge(...$pairs))
            ->pluck('id', 'email');

        $relations = [];
        foreach ($pairs as [$firstEmail, $secondEmail]) {
            $firstId = $playerIds->get($firstEmail) ?? throw new RuntimeException("找不到範例玩家 {$firstEmail}");
            $secondId = $playerIds->get($secondEmail) ?? throw new RuntimeException("找不到範例玩家 {$secondEmail}");

            $relations[] = ['requester_id' => $firstId, 'receiver_id' => $secondId];
            $relations[] = ['requester_id' => $secondId, 'receiver_id' => $firstId];
        }

        Friend::query()->insertOrIgnore($relations);
    }
}
