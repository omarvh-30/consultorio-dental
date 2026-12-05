@extends('layouts.app')

@section('content')
    <x-record-form title="Editar paciente" icon="bi-person-vcard" :subtitle="$paciente->nombre"
                   :back-url="route('pacientes.index')" back-label="Volver a Pacientes"
                   :action="route('pacientes.update', $paciente)" method="PUT" submit-label="Guardar paciente" sticky-actions>
        @include('pacientes.form')
    </x-record-form>
@endsection
