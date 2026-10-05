<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Merchant;

class MerchantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $merchants = require '/var/www/seed-data/Merchants.php';

        foreach ($merchants as $merchantData) {
            Merchant::updateOrCreate(
                ['name' => $merchantData['name']],
                $merchantData
            );
        }
    }
}
