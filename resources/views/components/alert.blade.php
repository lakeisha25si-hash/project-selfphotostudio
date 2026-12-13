@props([
    'type' => 'info',
    'dismissible' => true,
])

<div {{ $attributes->class(['alert', 'alert-'.$type]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <div class="flex-1">{{ $slot }}</div>

    @if ($dismissible)
        <button type="button" data-dismiss class="-my-1 rounded-full px-2 py-1 text-lg leading-none opacity-70 hover:opacity-100" aria-label="Tutup pesan">&times;</button>
    @endif
</div>
