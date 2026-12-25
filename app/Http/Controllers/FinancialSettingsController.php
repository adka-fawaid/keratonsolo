<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DistributionTariff;
use App\Models\FinancialSetting;
use App\Models\TicketCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinancialSettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.index', [
            'categories' => TicketCategory::query()->orderBy('id')->get(),
            'tariffs' => DistributionTariff::query()->with('category')->orderBy('recipient')->orderBy('id')->get(),
            'settings' => FinancialSetting::query()->pluck('setting_value', 'setting_key'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'prices' => ['required', 'array'],
            'prices.*' => ['required', 'integer', 'min:0', 'max:100000000'],
            'financial' => ['required', 'array'],
            'financial.tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'financial.guide_fee_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'tariffs' => ['required', 'array'],
            'tariffs.*' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $before = [
                'prices' => TicketCategory::query()->pluck('price', 'code')->all(),
                'settings' => FinancialSetting::query()->pluck('setting_value', 'setting_key')->all(),
                'tariffs' => DistributionTariff::query()->pluck('tariff', 'id')->all(),
            ];
            $categories = TicketCategory::query()->whereIn('code', array_keys($data['prices']))->get()->keyBy('code');
            foreach ($data['prices'] as $code => $price) {
                abort_unless(isset($categories[$code]), 422, 'Kategori tarif tidak dikenal.');
                $categories[$code]->update(['price' => $price]);
            }
            foreach ($data['financial'] as $key => $value) {
                FinancialSetting::query()->updateOrCreate(['setting_key' => $key], ['setting_value' => (string) $value]);
            }
            $tariffs = DistributionTariff::query()->whereIn('id', array_keys($data['tariffs']))->get()->keyBy('id');
            abort_unless($tariffs->count() === count($data['tariffs']), 422, 'Ada tarif setoran yang tidak dikenal.');
            foreach ($data['tariffs'] as $id => $value) {
                $tariffs[$id]->update(['tariff' => $value]);
            }
            $guideRate = DistributionTariff::query()->where('recipient', 'KGPH')->whereNull('ticket_category_id')->value('tariff');
            if ($guideRate !== null) {
                FinancialSetting::query()->updateOrCreate(['setting_key' => 'guide_rate'], ['setting_value' => (string) $guideRate]);
            }
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'financial_settings.updated',
                'model_type' => FinancialSetting::class,
                'description' => 'Master harga tiket dan tarif distribusi diperbarui.',
                'old_values' => $before,
                'new_values' => $data,
            ]);
        });

        return back()->with('success', 'Master tarif berhasil diperbarui.');
    }
}
