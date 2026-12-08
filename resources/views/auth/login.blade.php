<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · PRADATA-MQ</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-marine-950 text-marine-950 antialiased">
<main class="grid min-h-screen place-items-center px-4 py-8 sm:px-6 lg:py-10">
    <section class="grid w-full max-w-5xl overflow-hidden rounded-2xl border border-marine-800/30 bg-white shadow-xl shadow-marine-950/20 lg:grid-cols-[1.08fr_.92fr]">
        <div class="hidden min-h-[650px] flex-col justify-between bg-gradient-to-br from-marine-800 to-marine-950 p-8 text-white sm:p-10 lg:flex lg:p-12">
            <div class="flex items-center gap-3">
                <img src="/logo-pmq.png" alt="Logo PMQ" class="size-12 object-contain">
                <div><p class="text-xl font-bold">PRADATA-MQ</p><p class="text-sm text-ocean-200/70">Monthly &amp; Quarterly Data</p></div>
            </div>
            <div>
                <h1 class="max-w-md text-4xl font-bold leading-tight tracking-tight">Pelaporan bulanan dan triwulanan dalam satu aplikasi.</h1>
                <p class="mt-5 max-w-md text-base leading-7 text-ocean-50/70">Dengan pengayaan KUSUKA terintegrasi <em>(khusus data triwulan)</em>.</p>
            </div>
            <p class="text-xs text-ocean-200/45">2026, Timja Data - Sekretariat BPPSDMKP - KKP</p>
        </div>

        <div class="flex min-h-[600px] items-center px-6 py-10 sm:min-h-[620px] sm:px-12 sm:py-12">
            <div class="w-full">
                <div class="mb-8 sm:mb-10 lg:hidden">
                    <img src="/logo-pmq.png" alt="Logo PMQ" class="size-12 object-contain">
                </div>
                <h2 class="text-3xl font-bold tracking-tight">Selamat Datang</h2>
                <p class="mt-3 text-sm leading-6 text-slate-500">Masuk ke akun Anda dengan menggunakan alamat email dan kata sandi yang telah diberikan oleh Administrator PRADATA-MQ.</p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="form-label">Alamat email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-input focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2" placeholder="nama@pradata.test">
                        @error('email')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password" class="form-label">Kata sandi</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2" placeholder="••••••••">
                        @error('password')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex min-h-11 items-center gap-3 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-marine-100 text-ocean-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">
                        Ingat saya di perangkat ini
                    </label>
                    <button class="btn-primary min-h-11 w-full focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2">Masuk ke PRADATA-MQ</button>
                </form>
            </div>
        </div>
    </section>
</main>
</body>
</html>
