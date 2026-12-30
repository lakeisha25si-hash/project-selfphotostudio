@php
    $hasFlash = session('success') || session('error') || session('status') || session('info');
@endphp

@if ($hasFlash)
    <div {{ $attributes->class(['space-y-3']) }}>
        @if (session('success'))
            <x-alert type="success">{{ session('success') }}</x-alert>
        @endif

        @if (session('error'))
            <x-alert type="error">{{ session('error') }}</x-alert>
        @endif

        @if (session('status'))
            <x-alert type="info">{{ session('status') }}</x-alert>
        @endif

        @if (session('info'))
            <x-alert type="info">{{ session('info') }}</x-alert>
        @endif
    </div>
@endif
