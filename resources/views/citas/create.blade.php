@extends('layouts.app')

@section('content')
    <x-record-form title="Nueva cita" icon="bi-calendar-plus"
                   :back-url="($contextoAgenda['agenda_origen'] ?? null) === 'paciente' && $pacienteSeleccionado
                        ? route('pacientes.show', $pacienteSeleccionado)
                        : ($contextoAgenda ? \App\Support\ConsultaAgenda::regreso($contextoAgenda) : route('citas.index'))"
                   back-label="Volver"
                   :action="route('citas.store')" submit-label="Guardar cita" sticky-actions>
        @include('citas.partials.contexto-agenda')
        @include('citas.form')
    </x-record-form>
@endsection
