<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SIM Gudang Puskesmas Halmahera</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-full bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-900 font-sans text-slate-800 antialiased">
<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center text-white">
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-500 text-3xl font-bold shadow-lg">+</div>
            <h1 class="text-2xl font-bold">SIM Gudang</h1>
            <p class="text-sm text-slate-300">Puskesmas Halmahera</p>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-xl sm:p-8">
            <h2 class="mb-1 text-lg font-semibold">Masuk ke akun Anda</h2>
            <p class="mb-5 text-sm text-slate-500">Gunakan email dan password yang terdaftar.</p>

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                </div>
                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600"> Ingat saya
                </label>
                <button class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Masuk</button>
            </form>

            @if (app()->environment('local'))
                <div class="mt-6 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                    <div class="mb-1 font-semibold text-slate-700">Akun demo (password: <code>password</code>)</div>
                    <div>Manajemen: admin@halmahera.test</div>
                    <div>Gudang: gudang@halmahera.test</div>
                    <div>Poli: poli@halmahera.test</div>
                </div>
            @endif
        </div>
    </div>
</div>
</body>
</html>
