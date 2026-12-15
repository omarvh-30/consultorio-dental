@extends('layouts.app')

@section('content')
<div class="container py-4">
    <a href="{{ route('pacientes.index') }}" class="record-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a Pacientes
    </a>

    <div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h3 header-title mb-0">
            <i class="bi bi-people me-2 text-primary" aria-hidden="true"></i> Grupos de pacientes
        </h1>
        <a href="{{ route('pacientes.grupos.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nuevo grupo
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="record-panel">
        @if ($grupos->isEmpty())
            <p class="record-panel__body text-muted">Aún no hay grupos registrados.</p>
        @else
            <ul class="record-history">
                @foreach ($grupos as $grupo)
                    <li class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <x-patient-group-badge :group="$grupo" />
                        <a href="{{ route('pacientes.grupos.edit', $grupo) }}" class="btn btn-outline-secondary btn-sm"
                           aria-label="Editar grupo {{ $grupo->nombre }}">
                            <i class="bi bi-pencil me-1" aria-hidden="true"></i> Editar
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
