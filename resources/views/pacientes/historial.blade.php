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
        <section class="record-panel" aria-labelledby="paciente-historial-citas">
            <h2 id="paciente-historial-citas">
                <i class="bi bi-calendar-check" aria-hidden="true"></i> Historial de citas
            </h2>

            @if ($paciente->citas->isEmpty())
                <p class="record-panel__body text-muted">Este paciente aún no tiene citas registradas.</p>
            @else
                <ol class="record-history" role="list">
                    @foreach ($paciente->citas as $cita)
                        <li>
                            <div class="record-history__heading">
                                <div>
                                    <h3>
                                        <a href="{{ route('citas.show', $cita) }}" class="record-identity__name">
                                            {{ $cita->motivo }}
                                        </a>
                                    </h3>
                                    <time class="record-identity__caption" datetime="{{ $cita->fecha_hora->toIso8601String() }}">
                                        {{ $cita->fecha_hora->format('d/m/Y H:i') }}
                                    </time>
                                </div>
                                <x-appointment-status :status="$cita->estado" />
                            </div>

                            @if ($cita->evolucion)
                                <dl class="record-facts record-facts--notes">
                                    @include('citas.datos-evolucion', ['evolucion' => $cita->evolucion])
                                </dl>
                            @else
                                <p class="record-identity__caption mt-2">Sin nota clínica registrada.</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        @include('pacientes.datos-generales')
        @include('pacientes.informacion-medica')
    </div>
</div>
@endsection
