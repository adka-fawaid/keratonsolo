<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\TicketQrCodeService;
use Illuminate\View\View;

class TicketReceiptController extends Controller
{
    public function show(Sale $sale, TicketQrCodeService $qrCodes): View
    {
        abort_unless($sale->user_id === auth()->id() && $sale->payment_status === 'paid', 403);
        $sale->load(['user', 'items']);
        abort_unless(is_string($sale->receipt_token) && $sale->receipt_token !== '', 409, 'Token receipt untuk transaksi ini belum tersedia.');
        $qrCode = $qrCodes->dataUri($sale->receipt_token);

        return view('sales.receipt', compact('sale', 'qrCode'));
    }
}
