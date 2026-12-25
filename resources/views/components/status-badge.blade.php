@props(['status'])
@php
    $cls = match ($status) {
        'Menunggu' => 'bg-amber-100 text-amber-700 ring-amber-200',
        'Selesai' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
        'Selesai Sebagian' => 'bg-sky-100 text-sky-700 ring-sky-200',
        'Ditolak' => 'bg-red-100 text-red-700 ring-red-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
@endphp
<span class="badge {{ $cls }}">{{ $status }}</span>
