<?php

namespace Database\Seeders;

use App\Models\DistributionTariff;
use App\Models\FinancialSetting;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Domestik', 'code' => 'domestic', 'price' => 35000],
            ['name' => 'Pelajar', 'code' => 'student', 'price' => 25000],
            ['name' => 'Asing', 'code' => 'foreign', 'price' => 60000],
            ['name' => 'Kamera', 'code' => 'camera', 'price' => 50000],
        ])->mapWithKeys(function (array $category): array {
            $model = TicketCategory::query()->updateOrCreate(['code' => $category['code']], $category + ['is_active' => true]);

            return [$category['code'] => $model];
        });

        foreach ([
            ['setting_key' => 'tax_rate', 'setting_value' => '10', 'description' => 'Persentase pajak laporan'],
            ['setting_key' => 'guide_rate', 'setting_value' => '10000', 'description' => 'Nominal guide per tiket'],
            ['setting_key' => 'guide_fee_percentage', 'setting_value' => '50', 'description' => 'Persentase guide fee'],
        ] as $setting) {
            FinancialSetting::query()->updateOrCreate(['setting_key' => $setting['setting_key']], $setting);
        }

        $tariffs = [
            ['recipient' => 'Sinuhun', 'category' => 'domestic', 'tariff' => 15000],
            ['recipient' => 'Sasono Wilopo', 'category' => 'domestic', 'tariff' => 10000],
            ['recipient' => 'Sasono Wilopo', 'category' => 'student', 'tariff' => 15000],
            ['recipient' => 'Sasono Wilopo', 'category' => 'foreign', 'tariff' => 50000],
            ['recipient' => 'Sasono Wilopo', 'category' => 'camera', 'tariff' => 50000],
            ['recipient' => 'KGPH', 'category' => null, 'tariff' => 10000],
        ];

        foreach ($tariffs as $tariff) {
            DistributionTariff::query()->updateOrCreate(
                ['recipient' => $tariff['recipient'], 'ticket_category_id' => $tariff['category'] ? $categories[$tariff['category']]->id : null],
                ['tariff' => $tariff['tariff'], 'tax_rate' => 10, 'is_active' => true],
            );
        }

        if (app()->environment(['local', 'testing'])) {
            User::query()->updateOrCreate(['username' => 'admin'], [
                'name' => 'Administrator', 'email' => null, 'password' => 'password123', 'role' => 'admin', 'is_active' => true,
            ]);
            User::query()->updateOrCreate(['username' => 'kasir'], [
                'name' => 'Kasir Trial', 'email' => null, 'password' => 'password123', 'role' => 'cashier', 'is_active' => true,
            ]);
        }
    }
}
