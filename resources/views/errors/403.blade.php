<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · Akses Ditolak</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-full items-center justify-center p-6 font-sans text-slate-800">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl font-bold text-emerald-700">!</div>
        <div class="text-5xl font-extrabold text-slate-300">403</div>
        <h1 class="mt-2 text-xl font-semibold">Akses Ditolak</h1>
        <p class="mt-2 text-sm text-slate-500">{{ $exception->getMessage() ?: "Anda tidak memiliki hak akses untuk membuka halaman ini." }}</p>
        <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
            <a href="javascript:history.back()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">{{ auth()->check() ? 'Ke Dashboard' : 'Ke Halaman Login' }}</a>
        </div>
    </div>
</body>
</html>
