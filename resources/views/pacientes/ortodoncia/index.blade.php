@php
    $activa = $paciente->ortodoncias->first(fn ($tratamiento) => $tratamiento->estaAbierta());
    $historial = $paciente->ortodoncias->reject(fn ($tratamiento) => $tratamiento->is($activa));
    $modalOrtodoncia = session('ortodoncia_modal');
    $erroresOrtodoncia = $errors->ortodoncia;
@endphp

<div class="card border-0 shadow-sm mb-3">
    @if (!$modalOrtodoncia || ($modalOrtodoncia === 'nueva-ortodoncia' && $activa))
        @if ($erroresOrtodoncia->any())
            <div class="card-body pb-0">
                <div class="alert alert-warning mb-0" role="alert">{{ $erroresOrtodoncia->first() }}</div>
            </div>
        @endif
    @endif

    @if ($paciente->ortodoncias->isEmpty())
        <div class="card-body text-center p-4">
            <x-ortodoncia-icon class="fs-2 text-muted mb-2 bg-transparent border-0 p-0" />
            <h2 class="h6 fw-semibold mb-1">Sin registros de ortodoncia</h2>
            <p class="small text-muted mb-3">Inicia un tratamiento de ortodoncia para este paciente.</p>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#nueva-ortodoncia">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Nueva ortodoncia
            </button>
        </div>
    @else
        <div class="card-body">
            <div class="ortho-summary">
                <div class="ortho-avatar bg-primary flex-shrink-0">
                    <x-ortodoncia-icon class="fs-4 text-white bg-transparent border-0 p-0" />
                </div>
                <div class="ortho-main">
                    <div class="ortho-label">Tratamiento de ortodoncia</div>
                    <div class="ortho-value">{{ $activa ? 'Ortodoncia activa' : 'Sin ortodoncia activa' }}</div>
                    <small class="opacity-75">Registro y seguimiento clínico de ortodoncia</small>
                </div>
                <div class="d-flex flex-column align-items-end gap-2">
                    <span class="badge {{ $activa ? 'bg-success' : 'bg-secondary' }}">{{ $activa ? 'Activa' : 'Inactiva' }}</span>
                    @unless ($activa)
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#nueva-ortodoncia">
                            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Nuevo retratamiento
                        </button>
                    @endunless
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            @if ($activa)
                @include('pacientes.ortodoncia.tarjeta', ['tratamiento' => $activa])
            @endif
            @if ($historial->isNotEmpty())
                <h2 class="h6 fw-semibold mb-3">Historial de ortodoncia</h2>
                @foreach ($historial as $tratamiento)
                    @include('pacientes.ortodoncia.tarjeta')
                @endforeach
            @endif
        </div>
    @endif
</div>

@unless ($activa)
    @include('pacientes.ortodoncia.nueva')
@endunless

@foreach ($paciente->ortodoncias as $tratamiento)
    @include('pacientes.ortodoncia.seguimiento')
@endforeach

@push('scripts')
    @include('pacientes.ortodoncia.scripts')
@endpush
