<?php

namespace Database\Seeders;

use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MerchantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $merchants = require '/var/www/seed-data/Merchants.php';

        DB::transaction(function () use ($merchants): void {
            foreach ($merchants as $merchantData) {
                $merchant = Merchant::firstOrNew(['name' => $merchantData['name']]);
                $merchant->fill(Arr::except($merchantData, ['manager_email']));
                if ($merchant->manager_id === null) {
                    $manager = User::where('email', $merchantData['manager_email'])->firstOrFail();
                    $merchant->manager_id = $manager->id;
                }
                $merchant->save();
            }

            $this->call(MerchantMemberSeeder::class);
        });
    }
}
