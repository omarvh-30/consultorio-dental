@extends('layouts.app')

@section('content')
    <x-record-form title="Nuevo paciente" icon="bi-person-plus"
                   :back-url="route('pacientes.index')" back-label="Volver a Pacientes"
                   :action="route('pacientes.store')" submit-label="Guardar paciente" sticky-actions>
        @include('pacientes.form')
    </x-record-form>
@endsection
