@props(['route', 'query' => []])
<div class="flex flex-wrap items-center gap-2">
    <span class="text-xs text-slate-500">Unduh:</span>
    @foreach (['pdf' => 'PDF', 'xlsx' => 'Excel', 'csv' => 'CSV'] as $f => $label)
        <a href="{{ route($route, $query + ['format' => $f]) }}" class="btn-secondary btn-sm">{{ $label }}</a>
    @endforeach
</div>
