@extends('layouts.app')

@section('content')
    <x-record-form title="Editar cita" icon="bi-calendar-check"
                   :back-url="route('citas.index')" back-label="Volver a Citas"
                   :action="route('citas.update', $cita)" method="PUT" submit-label="Guardar cambios">
        @include('citas.form')
    </x-record-form>
@endsection
