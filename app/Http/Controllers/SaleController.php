<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\Sale;
use App\Models\TicketCategory;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $sales = Sale::query()->with('items')->where('user_id', $request->user()->id)
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('transaction_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('transaction_date', '<=', $to))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('invoice_number', 'like', '%'.$search.'%'))
            ->latest('transaction_date')->latest('id')->paginate(35)->withQueryString();

        return view('sales.index', compact('sales', 'filters'));
    }

    public function create(): View
    {
        return view('sales.form', [
            'sale' => null,
            'categories' => TicketCategory::query()->where('is_active', true)->orderBy('id')->get(),
            'submissionToken' => old('submission_token', (string) Str::uuid()),
        ]);
    }

    public function store(StoreSaleRequest $request, SaleService $service): RedirectResponse
    {
        $sale = $service->save($request->validated(), $request->user());

        return redirect()->route('cashier.sales.receipt', $sale);
    }

    public function edit(Sale $sale): View
    {
        abort_unless($sale->user_id === auth()->id() && $sale->payment_status === 'paid', 403);

        return view('sales.form', ['sale' => $sale->load('items'), 'categories' => TicketCategory::query()->where('is_active', true)->orderBy('id')->get()]);
    }

    public function update(StoreSaleRequest $request, Sale $sale, SaleService $service): RedirectResponse
    {
        abort_unless($sale->user_id === $request->user()->id && $sale->payment_status === 'paid', 403);
        $service->save($request->validated(), $request->user(), $sale);

        return redirect()->route('cashier.sales.index')->with('success', 'Koreksi transaksi '.$sale->invoice_number.' berhasil disimpan.');
    }
}
