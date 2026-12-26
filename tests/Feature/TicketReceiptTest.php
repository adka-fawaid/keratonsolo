<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_submission_issues_one_repeatable_transaction_qr_and_preview_is_repeatable(): void
    {
        $cashier = User::factory()->create(['name' => 'Kasir Receipt', 'role' => 'cashier']);
        $admin = User::factory()->create(['role' => 'admin']);
        $category = TicketCategory::query()->create([
            'name' => 'Domestik',
            'code' => 'domestic',
            'price' => 35000,
            'is_active' => true,
        ]);
        $student = TicketCategory::query()->create([
            'name' => 'Pelajar',
            'code' => 'student',
            'price' => 25000,
            'is_active' => true,
        ]);
        $submissionToken = (string) Str::uuid();
        $payload = [
            'submission_token' => $submissionToken,
            'transaction_date' => now()->toDateString(),
            'items' => [
                ['ticket_category_id' => $category->id, 'quantity' => 2],
                ['ticket_category_id' => $student->id, 'quantity' => 1],
            ],
        ];

        $this->actingAs($cashier)->post(route('cashier.sales.store'), $payload);
        $sale = Sale::query()->with('items')->sole();
        $this->assertSame($submissionToken, $sale->submission_token);
        $this->assertSame(3, $sale->total_quantity);
        $this->assertCount(2, $sale->items);
        $receiptToken = $sale->receipt_token;
        $qrCode = app(TicketQrCodeService::class)->dataUri($receiptToken);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrCode);
        $this->assertStringContainsString('<svg', (string) base64_decode(substr($qrCode, strlen('data:image/svg+xml;base64,')), true));

        $receiptUrl = route('cashier.sales.receipt', $sale);
        $firstResponse = $this->actingAs($cashier)->get($receiptUrl);
        $firstResponse
            ->assertOk()
            ->assertSee('KERATON SURAKARTA')
            ->assertSee($sale->invoice_number)
            ->assertSee('Kasir Receipt')
            ->assertSee('Cetak via browser')
            ->assertSee('Domestik')
            ->assertSee('Pelajar')
            ->assertSee('data:image/svg+xml;base64,', false);
        $this->assertSame(1, substr_count($firstResponse->getContent(), 'data:image/svg+xml;base64,'));
        $this->assertStringContainsString($qrCode, $firstResponse->getContent());
        $this->get($receiptUrl)->assertOk()->assertSee($qrCode, false);
        $this->assertSame($receiptToken, Sale::query()->findOrFail($sale->id)->receipt_token);

        $retry = $this->post(route('cashier.sales.store'), $payload);
        $retry->assertRedirect($receiptUrl);
        $this->assertSame(1, Sale::query()->count());
        $this->assertSame(2, SaleItem::query()->count());
        $this->assertSame(0, DB::table('issued_tickets')->count());

        $transactionDate = $sale->transaction_date->toDateString();
        $this->actingAs($admin)
            ->get(route('dashboard', ['from' => $transactionDate, 'to' => now()->addDay()->toDateString()]))
            ->assertOk()
            ->assertSee($sale->invoice_number);
    }

    public function test_receipt_is_not_visible_to_another_cashier(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $otherCashier = User::factory()->create(['role' => 'cashier']);
        $category = TicketCategory::query()->create([
            'name' => 'Pelajar',
            'code' => 'student',
            'price' => 25000,
            'is_active' => true,
        ]);
        $this->actingAs($cashier)->post(route('cashier.sales.store'), [
            'submission_token' => (string) Str::uuid(),
            'transaction_date' => now()->toDateString(),
            'items' => [['ticket_category_id' => $category->id, 'quantity' => 1]],
        ]);

        $sale = Sale::query()->sole();
        $this->actingAs($otherCashier)
            ->get(route('cashier.sales.receipt', $sale))
            ->assertForbidden();
    }
}
