<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Keraton Solo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-slate-900">
    <main class="grid min-h-screen lg:grid-cols-2">
        <section class="hidden flex-col justify-between bg-[#0e2340] p-12 text-white lg:flex">
            <div><p class="text-sm uppercase tracking-[.3em] text-amber-300">Sistem Administrasi &amp; Keuangan</p><h1 class="mt-8 max-w-lg text-5xl font-semibold leading-tight">Keraton Solo</h1><p class="mt-4 max-w-md text-lg text-slate-300">Pencatatan penjualan tiket offline dan laporan setoran dalam satu tempat.</p></div>
            <p class="text-sm text-slate-400">Administrasi penjualan tiket</p>
        </section>
        <section class="flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-md rounded-3xl border border-stone-200 bg-white p-8 shadow-xl shadow-slate-900/5 sm:p-10">
                <p class="text-sm font-semibold uppercase tracking-[.2em] text-amber-700">Keraton Solo</p>
                <h2 class="mt-3 text-3xl font-semibold">Selamat datang</h2>
                <p class="mt-2 text-sm text-slate-500">Masuk menggunakan akun administrasi atau kasir.</p>
                @auth
                    <div class="mt-5 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                        Browser ini sedang masuk sebagai <strong>{{ auth()->user()->name }}</strong>. Masukkan akun lain untuk berpindah akun di browser ini.
                    </div>
                @endauth
                @if ($errors->any())<div class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
                <form class="mt-8 space-y-5" method="post" action="{{ route('login.store') }}">
                    @csrf
                    <label class="block text-sm font-medium">Nama pengguna<input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-amber-600 focus:ring-4 focus:ring-amber-600/10"></label>
                    <label class="block text-sm font-medium">Kata sandi<input type="password" name="password" autocomplete="current-password" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-amber-600 focus:ring-4 focus:ring-amber-600/10"></label>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-amber-700"> Ingat saya</label>
                    <button class="w-full rounded-xl bg-[#12315a] px-5 py-3 font-semibold text-white shadow-lg shadow-blue-950/15 transition hover:bg-[#1b477c]">Masuk ke aplikasi</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
