@props(['status'])

@php
    [$etiqueta, $tono, $icono] = match ($status) {
        'programada' => ['Programada', 'warning', 'bi-clock'],
        'atendida' => ['Atendida', 'success', 'bi-check-circle'],
        'cancelada' => ['Cancelada', 'danger', 'bi-x-circle'],
        default => [ucfirst($status), 'neutral', 'bi-info-circle'],
    };
@endphp

<span class="record-pill record-pill--{{ $tono }}">
    <i class="bi {{ $icono }}" aria-hidden="true"></i> {{ $etiqueta }}
</span>
