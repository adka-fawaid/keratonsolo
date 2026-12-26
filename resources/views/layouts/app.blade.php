<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Keraton Solo') · Sistem Administrasi &amp; Keuangan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f5f6f8] text-slate-900 antialiased">
    <div class="min-h-screen lg:pl-64">
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col bg-[#102744] text-white lg:flex">
            <a href="{{ auth()->user()->isAdmin() ? route('dashboard') : route('cashier.sales.index') }}" class="flex items-center gap-3 border-b border-white/10 px-6 py-6">
                <span class="grid size-11 place-items-center rounded-xl border border-amber-300/30 bg-amber-300/10 text-xl text-amber-300">♛</span>
                <span><strong class="block text-lg leading-tight">Keraton Solo</strong><small class="text-xs text-slate-300">Sistem Administrasi &amp; Keuangan</small></span>
            </a>
            <nav class="flex-1 space-y-1 px-3 py-6 text-sm">
                @if (auth()->user()->isAdmin())
                    <p class="mb-3 px-3 text-[11px] font-semibold uppercase tracking-[.18em] text-slate-400">Menu utama</p>
                    <a href="{{ route('dashboard') }}" class="side-link {{ request()->routeIs('dashboard') ? 'side-link-active' : '' }}"><span>⌂</span> Ringkasan</a>
                    <a href="{{ route('admin.sales.index') }}" class="side-link {{ request()->routeIs('admin.sales.*') ? 'side-link-active' : '' }}"><span>▣</span> Semua transaksi</a>
                    <a href="{{ route('reports.index', 'penjualan') }}" class="side-link"><span>▤</span> Laporan penjualan</a>
                    <a href="{{ route('reports.index', 'sinuhun') }}" class="side-link"><span>♜</span> Setoran Sinuhun</a>
                    <a href="{{ route('reports.index', 'sasono') }}" class="side-link"><span>♜</span> Setoran Sasono Wilopo</a>
                    <a href="{{ route('reports.index', 'kgph') }}" class="side-link"><span>♜</span> Setoran KGPH</a>
                    <div class="my-5 border-t border-white/10"></div>
                    <p class="mb-3 px-3 text-[11px] font-semibold uppercase tracking-[.18em] text-slate-400">Pengaturan</p>
                    <a href="{{ route('settings.edit') }}" class="side-link"><span>⚙</span> Master tarif</a>
                    <a href="{{ route('cashiers.index') }}" class="side-link"><span>♙</span> Manajemen kasir</a>
                    <a href="{{ route('costs.index') }}" class="side-link"><span>₨</span> Uang makan</a>
                    <a href="{{ route('audit.index') }}" class="side-link"><span>◷</span> Audit log</a>
                @else
                    <p class="mb-3 px-3 text-[11px] font-semibold uppercase tracking-[.18em] text-slate-400">Kasir</p>
                    <a href="{{ route('cashier.sales.create') }}" class="side-link {{ request()->routeIs('cashier.sales.create') ? 'side-link-active' : '' }}"><span>＋</span> Input penjualan</a>
                    <a href="{{ route('cashier.sales.index') }}" class="side-link {{ request()->routeIs('cashier.sales.index') ? 'side-link-active' : '' }}"><span>▤</span> Riwayat transaksi</a>
                @endif
            </nav>
            <div class="border-t border-white/10 p-4"><div class="flex items-center gap-3 rounded-xl bg-white/5 p-3"><span class="grid size-9 place-items-center rounded-full bg-slate-600 font-semibold">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="min-w-0 flex-1"><strong class="block truncate text-sm">{{ auth()->user()->name }}</strong><small class="text-slate-400">{{ auth()->user()->isAdmin() ? 'Administrator' : 'Kasir' }}</small></span></div></div>
        </aside>

        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
            <div class="flex min-h-[76px] items-center justify-between gap-4 px-5 sm:px-8">
                <div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-[.16em] text-amber-700">Keraton Solo</p><h1 class="truncate text-xl font-semibold sm:text-2xl">@yield('title', 'Dashboard')</h1></div>
                <div class="flex shrink-0 items-center gap-2">
                    <a href="{{ route('login') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Ganti akun</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Keluar</button></form>
                </div>
            </div>
            <nav class="flex gap-2 overflow-x-auto border-t border-slate-100 px-4 py-2 text-xs lg:hidden">
                @if (auth()->user()->isAdmin())
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('dashboard') }}">Ringkasan</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('admin.sales.index') }}">Transaksi</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('reports.index', 'penjualan') }}">Penjualan</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('reports.index', 'sinuhun') }}">Sinuhun</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('reports.index', 'sasono') }}">Sasono</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('reports.index', 'kgph') }}">KGPH</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('settings.edit') }}">Tarif</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('cashiers.index') }}">Kasir</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('costs.index') }}">Uang makan</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('audit.index') }}">Audit</a>
                @else
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('cashier.sales.create') }}">Input penjualan</a>
                    <a class="whitespace-nowrap rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('cashier.sales.index') }}">Riwayat transaksi</a>
                @endif
            </nav>
        </header>
        <main class="mx-auto max-w-[1600px] space-y-6 px-4 py-6 sm:px-7 lg:px-8">
            @if (session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
            @if ($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
</body>
</html>
