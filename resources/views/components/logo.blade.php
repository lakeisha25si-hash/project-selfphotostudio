<a href="{{ route('home') }}" {{ $attributes->class(['inline-flex items-center gap-2 font-display text-xl font-bold tracking-tight text-ink']) }} aria-label="{{ config('app.name') }}, ke beranda">
    <span class="size-3 rounded-full bg-accent" aria-hidden="true"></span>
    {{ config('app.name') }}
</a>
