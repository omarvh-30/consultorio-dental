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
                <p class="record-hero__label">Ficha del paciente</p>
                <h1>{{ $paciente->nombre }}</h1>
                <x-patient-type-badges :patient="$paciente" />
            </div>
        </div>

        <div class="record-hero__actions">
            <a href="{{ route('pacientes.odontograma', $paciente) }}" class="btn btn-primary">
                <i class="fa-solid fa-teeth-open" aria-hidden="true"></i> Odontograma
            </a>
            <a href="{{ route('citas.create.paciente', ['paciente' => $paciente, 'agenda_origen' => 'paciente']) }}" class="btn btn-outline-primary">
                <i class="bi bi-calendar-plus" aria-hidden="true"></i> Agendar cita
            </a>
            <a href="{{ route('pacientes.historial', $paciente) }}" class="btn btn-outline-secondary">
                <i class="bi bi-file-medical" aria-hidden="true"></i> Historial
            </a>
            <a href="{{ route('pacientes.edit', $paciente) }}" class="btn btn-outline-secondary">
                <i class="bi bi-pencil" aria-hidden="true"></i> Editar
            </a>
        </div>
    </header>

    @if ($citasHoy->isNotEmpty())
        <section class="record-panel mb-3" aria-labelledby="paciente-citas-hoy">
            <h2 id="paciente-citas-hoy"><i class="bi bi-calendar-event" aria-hidden="true"></i> Citas de hoy</h2>
            <ul class="list-group list-group-flush">
                @foreach ($citasHoy as $citaHoy)
                    <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span><strong>{{ $citaHoy->fecha_hora->format('H:i') }}</strong> · {{ $citaHoy->motivo }}</span>
                        <a class="btn btn-primary btn-sm" href="{{ \App\Support\ConsultaAgenda::odontograma($citaHoy, ['agenda_origen' => 'paciente']) }}">
                            Atender consulta
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="record-detail__layout">
        @include('pacientes.datos-generales')

        <section class="record-panel" aria-labelledby="paciente-emergencia">
            <h2 id="paciente-emergencia"><i class="bi bi-telephone-forward" aria-hidden="true"></i> Contacto de emergencia</h2>
            <dl class="record-facts record-facts--single">
                <div>
                    <dt>Nombre</dt>
                    <dd>{{ $paciente->contacto_emergencia ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Teléfono</dt>
                    <dd>
                        @if ($paciente->telefono_emergencia)
                            <a href="tel:{{ $paciente->telefono_emergencia }}">{{ $paciente->telefono_emergencia }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="record-panel record-panel--wide" aria-labelledby="paciente-consulta">
            <h2 id="paciente-consulta"><i class="bi bi-chat-left-text" aria-hidden="true"></i> Motivo de consulta</h2>
            <p class="record-notes">{{ $paciente->motivo_consulta ?: '—' }}</p>
        </section>

        @include('pacientes.informacion-medica')
    </div>
</div>
@endsection
