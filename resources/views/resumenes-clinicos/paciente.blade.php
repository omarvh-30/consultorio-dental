@extends('layouts.app')

@section('content')
    <div class="container record-detail py-4">
        <a href="{{ route('pacientes.historial', $paciente) }}" class="record-back">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al historial
        </a>
        <header class="record-hero">
            <div class="record-identity">
                <x-record-avatar :name="$paciente->nombre" class="record-avatar--large" />
                <div>
                    <h1>Resúmenes clínicos</h1>
                    <p class="record-identity__caption">{{ $paciente->nombre }}</p>
                </div>
            </div>
            <div class="record-hero__actions">
                <a href="{{ route('pacientes.resumenes.create', $paciente) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo resumen
                </a>
            </div>
        </header>

        @include('resumenes-clinicos.listado')
    </div>
@endsection
