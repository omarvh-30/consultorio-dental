@php
    $guardaActivo = $paciente->guardas->first(fn ($guarda) => $guarda->fecha_termino === null);
    $puedeRegistrar = !$guardaActivo || $guardaActivo->entregadoYLiquidado();
    $seguimientoSeleccionado = $paciente->guardas->firstWhere('id', session('guarda_seguimiento'));
@endphp

<div class="card border-0 shadow-sm mb-3">
    @if ($paciente->guardas->isNotEmpty())
        <div class="card-body">
            <div class="ortho-summary">
                <div class="ortho-avatar bg-primary bg-opacity-10 text-primary "><x-guarda-icon class="text-white bg-transparent border-0 p-0"/></div>
                <div class="ortho-main">
                    <div class="ortho-label">Aparatos ortopédicos</div>
                    <div class="ortho-value">{{ $guardaActivo ? 'Aparato activo' : 'Sin aparato activo' }}</div>
                    <small class="opacity-75">Registro y seguimiento clínico de aparatos ortopédicos</small>
                </div>
                <div class="d-flex flex-column align-items-end gap-2">
                    <span class="badge {{ $guardaActivo ? 'bg-success' : 'bg-secondary' }}">
                        {{ $guardaActivo ? 'Activo' : 'Inactivo' }}
                    </span>
                    @if ($puedeRegistrar)
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoGuarda">
                            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Nuevo aparato
                        </button>
                    @endif
                </div>
            </div>
        </div>
        <div class="card-body">
            @if ($errors->nuevaGuarda->has('guarda_activo'))
                <p class="alert alert-warning" role="alert">{{ $errors->nuevaGuarda->first('guarda_activo') }}</p>
            @endif
            @error('cierre')
                <p class="alert alert-warning" role="alert">{{ $message }}</p>
            @enderror

            @if ($guardaActivo)
                @if (!$puedeRegistrar)
                    <p class="small text-muted">Entrega y liquida el aparato activo para registrar otro.</p>
                @endif
                @include('pacientes.guardas.tarjeta', ['guarda' => $guardaActivo])
            @endif
            @if ($paciente->guardas->contains(fn ($guarda) => $guarda->fecha_termino !== null))
                <h2 class="h6 fw-semibold mb-3">Historial de aparatos</h2>
            @endif
            @foreach ($paciente->guardas as $guarda)
                @unless ($guardaActivo?->is($guarda))
                    @include('pacientes.guardas.tarjeta')
                @endunless
            @endforeach
        </div>
    @else
        <div class="card-body text-center p-4">
            <x-guarda-icon class="fs-2 text-muted mb-2 bg-transparent border-0 p-0" />
            <h2 class="h6 fw-semibold mb-1">Sin registros de aparatos ortopédicos</h2>
            <p class="small text-muted mb-3">Registra un aparato para este paciente.</p>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoGuarda">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Nuevo aparato
            </button>
        </div>
    @endif
</div>

@if ($puedeRegistrar)
    @include('pacientes.guardas.nuevo')
@endif

@foreach ($paciente->guardas as $guarda)
    @include('pacientes.guardas.seguimiento', ['seleccionado' => $seguimientoSeleccionado?->is($guarda)])
@endforeach
