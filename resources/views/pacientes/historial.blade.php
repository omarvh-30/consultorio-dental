@extends('layouts.app')

@section('content')
<div class="container record-detail py-4">
    <a href="{{ route('pacientes.index') }}" class="record-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a Pacientes
    </a>

    <header class="record-hero">
        <div class="record-identity">
            <x-record-avatar :name="$paciente->nombre" class="record-avatar--large" />
            <div>
                <p class="record-hero__label">Historia clínica</p>
                <h1>{{ $paciente->nombre }}</h1>
                <x-patient-type-badges :patient="$paciente" />
            </div>
        </div>

        <div class="record-hero__actions">
            <a href="{{ route('pacientes.show', $paciente) }}" class="btn btn-outline-secondary">
                <i class="bi bi-person-vcard" aria-hidden="true"></i> Ficha del paciente
            </a>
            <a href="{{ route('pacientes.resumenes.index', $paciente) }}" class="btn btn-outline-secondary">
                <i class="bi bi-file-earmark-medical" aria-hidden="true"></i> Resumen clínico
            </a>
            <a href="{{ route('pacientes.odontograma', $paciente) }}" class="btn btn-primary">
                <i class="fa-solid fa-teeth-open" aria-hidden="true"></i> Odontograma
            </a>
        </div>
    </header>

    <div class="d-grid gap-3">
        @include('pacientes.consulta.historial-citas', ['citasHistorial' => $paciente->citas])

        <section class="record-panel" aria-labelledby="resumen-paciente">
            <h2 id="resumen-paciente"><i class="bi bi-person-vcard" aria-hidden="true"></i> Datos del paciente</h2>
            <div class="historial-paciente-datos">
                <div>
                    <h3>Datos generales y contacto</h3>
                    @include('pacientes.partials.datos-generales-campos')
                </div>
                <div>
                    <h3>Información médica</h3>
                    @include('pacientes.partials.informacion-medica-campos')
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
