<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $sale->invoice_number }} · Keraton Solo</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 12px; background: #f1f3f5; color: #111; font-family: Arial, Helvetica, sans-serif; }
        .receipt-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin: 0 auto 16px; max-width: 80mm; }
        .receipt-actions a, .receipt-actions button { border: 1px solid #cbd5e1; border-radius: 8px; padding: 9px 11px; background: white; color: #12345b; font-size: 12px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .receipt { width: min(80mm, 100%); margin: 0 auto; padding: 6mm 5mm; background: white; box-shadow: 0 8px 28px #0f172a1c; font-size: 12px; line-height: 1.4; }
        .center { text-align: center; }
        .brand { margin: 0; font-size: 17px; font-weight: 800; line-height: 1.15; }
        .subtitle { margin: 4px 0 0; font-size: 11px; letter-spacing: .12em; }
        .divider { margin: 12px 0; border: 0; border-top: 1px dashed #555; }
        .details { display: grid; grid-template-columns: auto 1fr; gap: 4px 10px; }
        .details span:nth-child(even) { text-align: right; overflow-wrap: anywhere; }
        .line-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 3px 8px; padding: 4px 0; }
        .line-item small { color: #333; font-size: 11px; }
        .total { display: flex; justify-content: space-between; gap: 8px; padding-top: 8px; font-size: 14px; font-weight: 800; }
        .ticket-code { padding: 8px 0; text-align: center; }
        .ticket-code + .ticket-code { border-top: 1px dashed #777; }
        .ticket-code h2 { margin: 0; font-size: 12px; }
        .ticket-code p { margin: 3px 0; }
        .ticket-code img { display: block; width: 40mm; height: 40mm; margin: 8px auto 4px; image-rendering: pixelated; }
        .footer { margin: 10px 0 0; text-align: center; }
        @media print {
            @page { size: 80mm auto; margin: 0; }
            body { padding: 0; background: white; }
            .receipt-actions { display: none !important; }
            .receipt { width: 80mm; max-width: none; margin: 0; padding: 4mm; box-shadow: none; }
            .ticket-code { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <nav class="receipt-actions" aria-label="Aksi receipt">
        <a href="{{ route('cashier.sales.create') }}">Kembali ke transaksi</a>
        <a href="{{ route('cashier.sales.index', ['search' => $sale->invoice_number]) }}">Lihat transaksi</a>
        <a href="{{ route('cashier.sales.receipt', $sale) }}">Cetak ulang / buka receipt</a>
        <button type="button" onclick="window.print()">Cetak via browser</button>
    </nav>

    <main class="receipt">
        <header class="center">
            <h1 class="brand">KERATON SURAKARTA<br>HADININGRAT</h1>
            <p class="subtitle">TIKET MASUK</p>
        </header>

        <hr class="divider">
        <section class="details" aria-label="Informasi transaksi">
            <span>Tanggal</span><span>{{ $sale->created_at->format('d-m-Y H:i') }}</span>
            <span>No. transaksi</span><span>{{ $sale->invoice_number }}</span>
            <span>Kasir</span><span>{{ $sale->user->name }}</span>
            <span>Jumlah tiket</span><span>{{ number_format($sale->total_quantity, 0, ',', '.') }}</span>
        </section>

        <hr class="divider">
        <section aria-label="Rincian pembayaran">
            @foreach ($sale->items as $item)
                <div class="line-item">
                    <span>{{ $item->category_name_snapshot }} × {{ number_format($item->quantity, 0, ',', '.') }}</span>
                    <span>{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    <small>{{ number_format($item->quantity, 0, ',', '.') }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }}</small>
                    <small></small>
                </div>
            @endforeach
            <div class="total"><span>TOTAL</span><span>Rp {{ number_format($sale->gross_amount, 0, ',', '.') }}</span></div>
        </section>

        <hr class="divider">
        <section class="ticket-code center" aria-label="Kode receipt transaksi">
            <p><strong>QR RECEIPT TRANSAKSI</strong></p>
            <img src="{{ $qrCode }}" alt="QR receipt transaksi {{ $sale->invoice_number }}">
            <small>Satu kode untuk seluruh {{ number_format($sale->total_quantity, 0, ',', '.') }} tiket pada transaksi ini.</small>
        </section>

        <hr class="divider">
        <p class="footer">Terima kasih. Selamat berkunjung ke Keraton Solo.</p>
    </main>
</body>
</html>
