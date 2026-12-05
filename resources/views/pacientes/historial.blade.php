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
            <a href="{{ route('pacientes.odontograma', $paciente) }}" class="btn btn-primary">
                <i class="fa-solid fa-teeth-open" aria-hidden="true"></i> Odontograma
            </a>
        </div>
    </header>

    <div class="d-grid gap-3">
        @include('pacientes.consulta.historial-citas', ['citasHistorial' => $paciente->citas])

        @include('pacientes.datos-generales')
        @include('pacientes.informacion-medica')
    </div>
</div>
@endsection
