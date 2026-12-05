@props(['name'])

@php
    $iniciales = \Illuminate\Support\Str::of($name)->squish()->explode(' ')->take(2)
        ->map(fn ($palabra) => \Illuminate\Support\Str::substr($palabra, 0, 1))->implode('');
@endphp

<span {{ $attributes->class(['record-avatar']) }} aria-hidden="true">
    {{ \Illuminate\Support\Str::upper($iniciales) }}
</span>
