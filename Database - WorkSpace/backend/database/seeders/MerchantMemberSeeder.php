<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Merchant;
use App\Models\MerchantMember;

class MerchantMemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $members = require '/var/www/seed-data/MerchantMembers.php';

        foreach ($members as $memberData){
            $user = User::where(
                'email',
                $memberData['email']
            )->firstOrFail();

            $merchant = Merchant::where(
                'name',
                $memberData['merchant']
            )->firstOrFail();

            MerchantMember::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'merchant_id' => $merchant->id,
                    'name' => $memberData['name'],
                    'join_date' => $memberData['join_date'],
                    'level' => $memberData['level'],
                ]
            );
        }
    }
}