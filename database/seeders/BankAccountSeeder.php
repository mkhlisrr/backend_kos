<?php

namespace Database\Seeders;

use App\Models\BankAccount;
use App\Models\Kos;
use Illuminate\Database\Seeder;

class BankAccountSeeder extends Seeder
{
    public function run(): void
    {
        $banks = [
            ['BCA', '1234567890', 'Admin KosKita'],
            ['BSI', '9876543210', 'Admin KosKita'],
        ];

        $kos = Kos::all();
        foreach ($kos as $k) {
            foreach ($banks as [$bankName, $accNum, $holder]) {
                BankAccount::firstOrCreate(
                    ['kos_id' => $k->id, 'account_number' => $accNum . $k->id],
                    [
                        'bank_name'      => $bankName,
                        'account_holder' => $holder,
                        'is_active'      => true,
                    ]
                );
            }
        }
    }
}
