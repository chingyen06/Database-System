<?php

namespace Database\Seeders;

use App\Models\Library;
use App\Models\Report;
use App\Models\Reporter;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public const DEMO_ACCOUNT_LOG = '【期末展示】此帳號已載入展示資料。';

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            TagSeeder::class,
            UserSeeder::class,
            MerchantSeeder::class,
            GameSeeder::class,
            RequirementSeeder::class,
            MediaSeeder::class,
            PlayerSeeder::class,
            FriendSeeder::class,
            AdminSeeder::class,
            LibrarySeeder::class,
        ]);

        DB::transaction(function (): void {
            $startedAt = $this->seedAccountLogs();
            $this->call([OrderSeeder::class, CartSeeder::class]);
            $this->seedReviews($startedAt);
            $this->seedReports($startedAt);
        }, 3);
    }

    private function seedAccountLogs(): CarbonInterface
    {
        $admin = User::where('email', 'admin1@example.com')->lockForUpdate()->firstOrFail();
        $startedAt = $admin->operateRecords()->firstOrCreate(
            ['log' => self::DEMO_ACCOUNT_LOG],
            ['datetime' => now()],
        )->datetime;

        $accounts = require '/var/www/seed-data/Users.php';
        foreach ($accounts as $account) {
            $user = User::where('email', $account['email'])->firstOrFail();
            $user->operateRecords()->firstOrCreate(['log' => self::DEMO_ACCOUNT_LOG], ['datetime' => $startedAt]);
        }

        return $startedAt;
    }

    private function seedReviews(CarbonInterface $startedAt): void
    {
        $reviews = [
            [
                'email' => 't113820016@ntut.org.tw',
                'game' => 'Bitburner',
                'content' => '【期末展示】用 JavaScript 把重複工作自動化，可以比較不同腳本的效率。',
            ],
            [
                'email' => 't113820019@ntut.org.tw',
                'game' => 'Hollow Knight',
                'content' => '【期末展示】地圖路線互相連通，拿到新能力後回到舊區域探索很有趣。',
            ],
            [
                'email' => 't113820024@ntut.org.tw',
                'game' => 'TIS-100',
                'content' => '【期末展示】同一題可以嘗試不同指令排程，再比較耗費的週期。',
            ],
        ];

        foreach ($reviews as $entry) {
            $user = User::where('email', $entry['email'])->firstOrFail();
            $playerId = $user->player()->firstOrFail()->user_id;
            $game = Library::findOrFail($playerId)->games()->where('games.name', $entry['game'])->sole();
            Review::firstOrCreate(
                ['player_id' => $playerId, 'game_id' => $game->id],
                ['content' => $entry['content'], 'datetime' => $startedAt],
            );
        }
    }

    private function seedReports(CarbonInterface $startedAt): void
    {
        $reports = [
            [
                'email' => 't113820016@ntut.org.tw',
                'role' => 'player',
                'handler' => 'admin1@example.com',
                'days_ago' => 1,
                'content' => '【期末展示】希望在庫藏頁提供依平台篩選的功能。',
                'result' => null,
            ],
            [
                'email' => 'merchant1@example.com',
                'role' => 'merchant_member',
                'handler' => 'admin2@example.com',
                'days_ago' => 3,
                'content' => '【期末展示】詢問如何調整商店的遊戲封面。',
                'result' => '可在賣家管理的遊戲編輯表單更新封面圖片網址。',
            ],
        ];

        foreach ($reports as $entry) {
            $user = User::where('email', $entry['email'])->firstOrFail();
            $identity = $entry['role'] === 'player'
                ? ['player_id' => $user->player()->firstOrFail()->user_id]
                : ['merchant_member_id' => $user->merchantMember()->firstOrFail()->user_id];
            $reporter = Reporter::firstOrCreate($identity);
            $datetime = $startedAt->copy()->subDays($entry['days_ago']);
            $resolved = $entry['result'] !== null;

            $report = $reporter->reports()->firstOrCreate(['content' => $entry['content']], [
                'datetime' => $datetime,
                'status' => $resolved ? Report::RESOLVED : Report::PENDING,
                'result' => $entry['result'],
            ]);

            if (! $report->wasRecentlyCreated) {
                continue;
            }

            $handler = User::where('email', $entry['handler'])->firstOrFail()->admin()->firstOrFail();
            $report->admin()->attach($handler->user_id);

            if ($resolved) {
                $report->activity()->createMany([
                    ['user_id' => $handler->user_id, 'datetime' => $datetime->copy()->addHour(), 'log' => '【期末展示】已受理案件。'],
                    ['user_id' => $handler->user_id, 'datetime' => $datetime->copy()->addHours(2), 'log' => '【期末展示】已結案。'],
                ]);
            }
        }
    }
}
