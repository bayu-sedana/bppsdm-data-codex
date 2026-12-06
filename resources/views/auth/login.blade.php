<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · PRADATA-MQ</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#062a38] text-slate-900 antialiased">
<main class="relative grid min-h-screen place-items-center overflow-hidden px-4 py-10">
    <div class="pointer-events-none absolute -left-20 top-16 size-80 rounded-full bg-teal-400/15 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-20 bottom-0 size-96 rounded-full bg-cyan-400/10 blur-3xl"></div>

    <section class="relative grid w-full max-w-5xl overflow-hidden rounded-[2rem] bg-white shadow-2xl shadow-black/30 lg:grid-cols-[1.08fr_.92fr]">
        <div class="hidden min-h-[650px] flex-col justify-between bg-gradient-to-br from-[#0b5363] to-[#07313f] p-12 text-white lg:flex">
            <div class="flex items-center gap-3">
                <div class="grid size-12 place-items-center rounded-2xl bg-teal-300 font-black text-[#07313f]">PMQ</div>
                <div><p class="text-xl font-bold">PRADATA-MQ</p><p class="text-sm text-cyan-100/70">BPPSDMKP</p></div>
            </div>
            <div>
                <span class="inline-flex rounded-full border border-teal-300/25 bg-teal-300/10 px-3 py-1 text-xs font-bold uppercase tracking-widest text-teal-200">Satu data, satu arah</span>
                <h1 class="mt-6 max-w-md text-4xl font-bold leading-tight tracking-tight">Pelaporan bulanan dan triwulanan dalam satu ruang kerja.</h1>
                <p class="mt-5 max-w-md text-base leading-7 text-cyan-50/70">Kelola data satker, validasi wilayah, serta pengayaan KUSUKA secara aman dan terukur.</p>
            </div>
            <p class="text-xs text-cyan-100/45">Kementerian Kelautan dan Perikanan Republik Indonesia</p>
        </div>

        <div class="flex min-h-[620px] items-center px-6 py-12 sm:px-12">
            <div class="w-full">
                <div class="mb-10 lg:hidden">
                    <div class="grid size-12 place-items-center rounded-2xl bg-teal-500 font-black text-white">PMQ</div>
                </div>
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-teal-700">Selamat datang</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight">Masuk ke akun Anda</h2>
                <p class="mt-3 text-sm leading-6 text-slate-500">Gunakan akun yang diberikan oleh administrator PRADATA-MQ.</p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Alamat email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-input" placeholder="nama@pradata.test">
                        @error('email')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Kata sandi</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input" placeholder="••••••••">
                        @error('password')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex items-center gap-3 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        Ingat saya di perangkat ini
                    </label>
                    <button class="w-full rounded-xl bg-[#0b5363] px-4 py-3.5 text-sm font-bold text-white shadow-lg shadow-cyan-950/15 transition hover:bg-[#083f4c] focus:outline-none focus:ring-4 focus:ring-teal-200">Masuk ke PRADATA-MQ</button>
                </form>
            </div>
        </div>
    </section>
</main>
</body>
</html>
