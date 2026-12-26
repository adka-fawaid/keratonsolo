<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\FinancialReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_dashboard_without_allocation_method_selection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    }

    public function test_alternative_allocation_report_is_not_available(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/laporan/alokasi')->assertNotFound();
        $this->get('/laporan/alokasi/export')->assertNotFound();
    }

    public function test_existing_financial_report_formula_is_preserved(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $domestic = TicketCategory::query()->create([
            'name' => 'Lokal',
            'code' => 'domestic',
            'price' => 35000,
            'is_active' => true,
        ]);

        $this->actingAs($cashier)->post(route('cashier.sales.store'), [
            'transaction_date' => now()->toDateString(),
            'submission_token' => (string) Str::uuid(),
            'items' => [['ticket_category_id' => $domestic->id, 'quantity' => 2]],
        ]);

        $sale = Sale::query()->firstOrFail();
        $transactionDate = CarbonImmutable::parse($sale->transaction_date->toDateString());
        $report = app(FinancialReportService::class)->forPeriod($transactionDate, $transactionDate->addDay());

        $this->assertSame(70000, $report['totals']['gross_amount']);
        $this->assertSame(20000, $report['totals']['guide_amount']);
        $this->assertSame(10000, $report['totals']['guide_fee']);
        $this->assertSame(30000, $report['totals']['sinuhun_amount']);
        $this->assertSame(20000, $report['totals']['sasono_domestic_amount']);
    }
}
