@php
    $vinculados = array_filter(\App\Models\Cita::SEGUIMIENTOS, fn ($tab) => $citaSeguimientos->{$tab.'_count'} > 0, ARRAY_FILTER_USE_KEY);
@endphp

@if ($vinculados)
    <div class="d-flex align-items-center flex-wrap gap-2 mt-2 small">
        <strong>Seguimientos de esta cita</strong>
        @foreach ($vinculados as $tab => $nombre)
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('pacientes.odontograma', [
                'paciente' => $citaSeguimientos->paciente_id,
                'cita' => $citaSeguimientos->id,
                'tab' => $tab,
                ...($contextoSeguimientos ?? []),
            ]) }}#tratamientos-odontograma">
                {{ $nombre }} · {{ $citaSeguimientos->{$tab.'_count'} }}
            </a>
        @endforeach
    </div>
@endif
