@extends('layouts.app')

@section('content')
@php
    $antecedentes = [
        'Alergias' => $paciente->alergias,
        'Tratamiento médico o medicamentos' => $paciente->tratamiento_medico,
        'Antecedentes heredofamiliares' => $paciente->antecedentes_heredofamiliares,
        'Antecedentes patológicos' => $paciente->antecedentes_patologicos,
        'Antecedentes no patológicos' => $paciente->antecedentes_no_patologicos,
        'Enfermedades relevantes' => $paciente->enfermedades,
        'Traumatismos' => $paciente->traumatismos,
        'Transfusiones o cirugías' => $paciente->transfusiones_cirugias,
    ];
    $sexo = match ($paciente->sexo) {
        'M' => 'Masculino',
        'F' => 'Femenino',
        default => $paciente->sexo ?: '—',
    };
@endphp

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
            <a href="{{ route('pacientes.historial', $paciente) }}" class="btn btn-outline-secondary">
                <i class="bi bi-file-medical" aria-hidden="true"></i> Historial
            </a>
            <a href="{{ route('pacientes.edit', $paciente) }}" class="btn btn-outline-secondary">
                <i class="bi bi-pencil" aria-hidden="true"></i> Editar
            </a>
        </div>
    </header>

    <div class="record-detail__layout">
        <section class="record-panel" aria-labelledby="paciente-datos">
            <h2 id="paciente-datos"><i class="bi bi-person-vcard" aria-hidden="true"></i> Datos generales y contacto</h2>
            <dl class="record-facts">
                <div>
                    <dt>Teléfono</dt>
                    <dd>
                        @if ($paciente->telefono)
                            <a href="tel:{{ $paciente->telefono }}">{{ $paciente->telefono }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Correo</dt>
                    <dd>
                        @if ($paciente->email)
                            <a href="mailto:{{ $paciente->email }}">{{ $paciente->email }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Fecha de nacimiento</dt>
                    <dd>
                        {{ $paciente->fecha_nacimiento
                            ? \Carbon\Carbon::parse($paciente->fecha_nacimiento)->format('d/m/Y')
                            : '—' }}
                    </dd>
                </div>
                <div>
                    <dt>Sexo</dt>
                    <dd>{{ $sexo }}</dd>
                </div>
                <div>
                    <dt>Tipo de sangre</dt>
                    <dd>{{ $paciente->tipo_sangre ?: '—' }}</dd>
                </div>
            </dl>
        </section>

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

        <section class="record-panel record-panel--wide" aria-labelledby="paciente-informacion-medica">
            <h2 id="paciente-informacion-medica"><i class="bi bi-heart-pulse" aria-hidden="true"></i> Información médica</h2>
            <dl class="record-facts record-facts--notes">
                @foreach ($antecedentes as $etiqueta => $valor)
                    <div>
                        <dt>{{ $etiqueta }}</dt>
                        <dd>{{ $valor ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>
</div>
@endsection
