@props(['href', 'label' => 'Kembali'])
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'btn-secondary btn-sm']) }}>
    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
    {{ $label }}
</a>
