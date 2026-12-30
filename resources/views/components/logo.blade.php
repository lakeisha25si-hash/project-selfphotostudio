<a href="{{ route('home') }}" {{ $attributes->class(['inline-flex items-center gap-2 font-display text-xl font-bold tracking-tight text-ink']) }} aria-label="{{ $brandName ?? config('app.name') }}, ke beranda">
    <span class="size-3 rounded-full border border-ink/20 bg-lovely" aria-hidden="true"></span>
    {{ $brandName ?? config('app.name') }}
</a>
