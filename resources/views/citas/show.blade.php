@extends('layouts.app')

@section('content')
<div class="container record-detail py-4">
    <a href="{{ route('citas.index') }}" class="record-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver a Citas
    </a>

    <header class="record-hero">
        <div class="record-identity">
            <x-record-avatar :name="$cita->paciente->nombre" class="record-avatar--large" />
            <div>
                <p class="record-hero__label">Detalle de la cita</p>
                <h1>{{ $cita->paciente->nombre }}</h1>
                <x-appointment-status :status="$cita->estado" />
            </div>
        </div>

        <div class="record-hero__actions">
            @if ($cita->estado !== 'atendida')
                <a href="{{ route('citas.edit', $cita) }}" class="btn btn-primary">
                    <i class="bi bi-pencil" aria-hidden="true"></i> Editar cita
                </a>
            @elseif (!$cita->evolucion)
                <a href="{{ route('evolucion.create', $cita) }}" class="btn btn-primary">
                    <i class="bi bi-file-medical" aria-hidden="true"></i> Registrar nota clínica
                </a>
            @endif
            <a href="{{ route('pacientes.show', $cita->paciente) }}" class="btn btn-outline-secondary">
                <i class="bi bi-person-vcard" aria-hidden="true"></i> Ficha del paciente
            </a>
            <a href="{{ route('pacientes.odontograma', $cita->paciente) }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-teeth-open" aria-hidden="true"></i> Odontograma
            </a>
        </div>
    </header>

    <div class="record-detail__layout">
        <section class="record-panel record-panel--wide" aria-labelledby="cita-datos">
            <h2 id="cita-datos"><i class="bi bi-calendar-check" aria-hidden="true"></i> Datos de la cita</h2>
            <dl class="record-facts">
                <div>
                    <dt>Fecha y hora</dt>
                    <dd>
                        <time datetime="{{ $cita->fecha_hora->toIso8601String() }}">
                            {{ ucfirst($cita->fecha_hora->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY')) }}
                            · {{ $cita->fecha_hora->format('H:i') }}
                        </time>
                    </dd>
                </div>
                <div>
                    <dt>Motivo</dt>
                    <dd>{{ $cita->motivo }}</dd>
                </div>
                <div class="record-panel--wide">
                    <dt>Observaciones</dt>
                    <dd class="record-notes">{{ $cita->observaciones ?: 'Sin observaciones' }}</dd>
                </div>
            </dl>
        </section>

        @if ($cita->evolucion)
            <section class="record-panel" aria-labelledby="cita-evolucion">
                <h2 id="cita-evolucion"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i> Evolución clínica</h2>
                <dl class="record-facts record-facts--single record-facts--notes">
                    <div>
                        <dt>Diagnóstico</dt>
                        <dd>{{ $cita->evolucion->diagnostico }}</dd>
                    </div>
                    <div>
                        <dt>Procedimiento</dt>
                        <dd>{{ $cita->evolucion->procedimiento }}</dd>
                    </div>
                    <div>
                        <dt>Indicaciones</dt>
                        <dd>{{ $cita->evolucion->indicaciones ?: 'Sin indicaciones' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="record-panel" aria-labelledby="cita-consentimiento">
                <h2 id="cita-consentimiento"><i class="bi bi-pen" aria-hidden="true"></i> Consentimiento del paciente</h2>
                <div class="record-panel__body">
                    <p class="mb-3">Acepto tratamiento y evolución descrita</p>
                    @if ($cita->evolucion->firma)
                        <figure class="mb-0">
                            <img src="{{ $cita->evolucion->firma->firma_base64 }}"
                                 class="record-signature"
                                 alt="Firma registrada del paciente">
                            <figcaption class="small text-muted mt-2">
                                Firmado el {{ $cita->evolucion->firma->created_at->format('d/m/Y H:i') }}
                            </figcaption>
                        </figure>
                    @else
                        <span class="record-pill record-pill--warning">
                            <i class="bi bi-pen" aria-hidden="true"></i> Sin firma registrada
                        </span>
                    @endif
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
