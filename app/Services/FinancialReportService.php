<?php

namespace App\Services;

use App\Models\DailyOperationalCost;
use App\Models\DistributionTariff;
use App\Models\FinancialSetting;
use App\Models\Sale;
use App\Models\TicketCategory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FinancialReportService
{
    public function __construct(private readonly FinancialCalculationService $calculator) {}

    /** @return array{days: Collection<int, array<string, mixed>>, totals: array<string, int>, categories: array<string, int>, recent: Collection<int, Sale>} */
    public function forPeriod(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $categories = TicketCategory::query()->whereIn('code', ['domestic', 'student', 'foreign', 'camera'])->get()->keyBy('code');
        $sales = Sale::query()->with('items.category')->where('payment_status', 'paid')
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])->get();
        $expenses = DailyOperationalCost::query()->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->get()->groupBy(fn (DailyOperationalCost $cost): string => $cost->expense_date->toDateString());
        $settings = FinancialSetting::query()->pluck('setting_value', 'setting_key');
        $distributionTariffs = DistributionTariff::query()->with('category')->where('is_active', true)->get();
        $rates = [
            'tax_rate' => (float) ($settings['tax_rate'] ?? 10),
            'guide_rate' => (int) ($settings['guide_rate'] ?? 10000),
            'guide_fee_percentage' => (float) ($settings['guide_fee_percentage'] ?? 50),
        ];
        foreach (['domestic', 'student', 'foreign', 'camera'] as $code) {
            $rates[$code.'_price'] = (int) ($categories[$code]?->price ?? 0);
        }
        foreach ($distributionTariffs as $tariff) {
            $recipient = match ($tariff->recipient) {
                'Sinuhun' => 'sinuhun',
                'Sasono Wilopo' => 'sasono',
                'KGPH' => 'kgph',
                default => null,
            };
            if ($recipient === null) {
                continue;
            }
            $code = $tariff->category?->code;
            $key = match ([$recipient, $code]) {
                ['sinuhun', 'domestic'] => 'sinuhun_tariff',
                ['sasono', 'domestic'] => 'sasono_domestic_tariff',
                ['sasono', 'student'] => 'sasono_student_tariff',
                ['sasono', 'foreign'] => 'sasono_foreign_tariff',
                ['sasono', 'camera'] => 'sasono_camera_tariff',
                ['kgph', null] => 'guide_rate',
                default => null,
            };
            if ($key !== null) {
                $rates[$key] = $tariff->tariff;
            }
        }

        $grouped = $sales->flatMap(fn (Sale $sale) => $sale->items->map(fn ($item) => [
            'date' => $sale->transaction_date->toDateString(),
            'code' => $item->category?->code ?? $categories->firstWhere('name', $item->category_name_snapshot)?->code,
            'quantity' => $item->quantity,
            'subtotal' => $item->subtotal,
        ]))->groupBy('date');
        $days = collect();
        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $key = $date->toDateString();
            $quantities = ['domestic' => 0, 'student' => 0, 'foreign' => 0, 'camera' => 0];
            $amounts = ['domestic' => 0, 'student' => 0, 'foreign' => 0, 'camera' => 0];
            foreach ($grouped->get($key, collect()) as $item) {
                if (isset($quantities[$item['code']])) {
                    $quantities[$item['code']] += $item['quantity'];
                    $amounts[$item['code']] += $item['subtotal'];
                }
            }
            $lunch = (int) $expenses->get($key, collect())->sum('amount');
            $days->push(['date' => $date, 'metrics' => $this->calculator->calculate($quantities, $lunch, $rates, $amounts), 'quantities' => $quantities]);
        }

        $keys = array_keys($this->calculator->calculate([], 0, $rates));
        $totals = array_fill_keys($keys, 0);
        foreach ($days as $day) {
            foreach ($day['metrics'] as $key => $value) {
                $totals[$key] += $value;
            }
        }

        return [
            'days' => $days,
            'totals' => $totals,
            'categories' => [
                'Domestik' => $totals['domestic_quantity'], 'Pelajar' => $totals['student_quantity'],
                'Asing' => $totals['foreign_quantity'], 'Kamera' => $totals['camera_quantity'],
            ],
            'recent' => Sale::query()->with(['items', 'user'])->where('payment_status', 'paid')->latest()->limit(6)->get(),
        ];
    }
}
