<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminSalesController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:paid,voided'],
        ]);
        $sales = Sale::query()->with(['items', 'user'])->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('transaction_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('transaction_date', '<=', $to))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->latest('transaction_date')->latest('id')->paginate(35)->withQueryString();

        return view('admin.sales', ['sales' => $sales, 'filters' => $filters]);
    }

    public function void(Request $request, Sale $sale): RedirectResponse
    {
        abort_unless($sale->payment_status === 'paid', 422, 'Hanya transaksi paid yang dapat dibatalkan.');

        DB::transaction(function () use ($request, $sale): void {
            $oldValues = $sale->only(['invoice_number', 'transaction_date', 'total_quantity', 'gross_amount', 'payment_status']);
            $sale->update(['payment_status' => 'voided']);
            AuditLog::query()->create([
                'user_id' => $request->user()->id, 'action' => 'sale.voided', 'model_type' => Sale::class, 'model_id' => $sale->id,
                'old_values' => $oldValues, 'new_values' => $sale->only(['invoice_number', 'transaction_date', 'total_quantity', 'gross_amount', 'payment_status']),
                'description' => 'Transaksi '.$sale->invoice_number.' dibatalkan tanpa menghapus histori.',
            ]);
        });

        return back()->with('success', 'Transaksi '.$sale->invoice_number.' ditandai voided.');
    }
}
