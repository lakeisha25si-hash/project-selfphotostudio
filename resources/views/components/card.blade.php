@props(['featured' => false])

<div {{ $attributes->class(['card', 'card-featured' => $featured]) }}>
    {{ $slot }}
</div>
