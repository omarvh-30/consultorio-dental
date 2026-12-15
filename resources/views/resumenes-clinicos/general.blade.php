@extends('layouts.app')

@section('content')
    <div class="container record-detail py-4">
        <header class="record-hero">
            <div class="record-identity">
                <span class="record-avatar record-avatar--large" aria-hidden="true"><i class="bi bi-file-earmark-medical"></i></span>
                <div><h1>Resúmenes clínicos</h1></div>
            </div>
            <div class="record-hero__actions">
                <a href="{{ route('resumenes-clinicos.seleccionar') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo resumen
                </a>
            </div>
        </header>

        @include('resumenes-clinicos.listado')
    </div>
@endsection
