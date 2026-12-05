@extends('layouts.app')

@section('content')
    <x-record-form title="Nueva cita" icon="bi-calendar-plus"
                   :back-url="route('citas.index')" back-label="Volver a Citas"
                   :action="route('citas.store')" submit-label="Guardar cita">
        @include('citas.form')
    </x-record-form>
@endsection
