@props([
    'src' => null,
    'alt' => '',
    'ratio' => '4 / 5',
    'tone' => 'sage',
])

@php
    $tones = [
        'sage' => 'bg-sage-soft text-sage',
        'blush' => 'bg-accent-soft text-accent/50',
        'sand' => 'bg-cream-deep text-sage',
    ];
@endphp

<div {{ $attributes->class(['relative overflow-hidden', $tones[$tone] ?? $tones['sage']]) }} style="aspect-ratio: {{ $ratio }};">
    {{-- Placeholder: terlihat bila foto belum ada atau gagal dimuat. --}}
    <svg class="absolute inset-0 m-auto h-3/5 w-3/5 opacity-60" viewBox="0 0 100 100" fill="currentColor" aria-hidden="true">
        <circle cx="50" cy="34" r="14" />
        <path d="M20 90c0-18 13-30 30-30s30 12 30 30z" />
    </svg>

    @if ($src)
        <img
            src="{{ $src }}"
            alt="{{ $alt }}"
            loading="lazy"
            decoding="async"
            class="absolute inset-0 h-full w-full object-cover"
            onerror="this.remove()"
        >
    @endif
</div>
