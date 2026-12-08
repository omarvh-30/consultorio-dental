@extends('layouts.app')
@php
    $plan = $planActivo;
    $mostrarOrtodoncia = $paciente->es_ortodoncia || $paciente->ortodoncias->isNotEmpty();
    $mostrarGuardas = $paciente->es_guardas || $paciente->guardas->isNotEmpty();
@endphp

@section('content')
<div class="container py-4">

@include('pacientes.consulta.confirmacion')

<header class="page-heading mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <a class="record-back mb-0" href="{{ $citaConsulta
            ? \App\Support\ConsultaAgenda::regreso($contextoConsulta, $citaConsulta)
            : route('pacientes.show', $paciente) }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            {{ !$citaConsulta || ($contextoConsulta['agenda_origen'] ?? null) === 'paciente' ? 'Volver a la ficha' : 'Volver a la agenda' }}
        </a>
        <div class="d-flex flex-wrap gap-2">
            @if ($citaConsulta && ($contextoConsulta['agenda_origen'] ?? null) !== 'paciente')
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('pacientes.show', $paciente) }}">
                    <i class="bi bi-person-vcard me-1" aria-hidden="true"></i> Ficha del paciente
                </a>
            @endif
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#consulta-historial">
                <i class="bi bi-clock-history me-1" aria-hidden="true"></i> Historial de citas
            </button>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3">
        <h1 class="h3 header-title mb-0 text-break">{{ $paciente->nombre }}</h1>

        @if ($mostrarOrtodoncia || $paciente->es_protesis || $mostrarGuardas)
            <ul class="consulta-tratamientos list-unstyled d-flex flex-wrap align-items-center gap-2 mb-0" aria-label="Tratamientos del paciente">
                @if ($mostrarOrtodoncia)
                    <li class="d-inline-flex align-items-center gap-1">
                        <x-ortodoncia-icon class="text-primary" /> Ortodoncia
                    </li>
                @endif
                @if ($paciente->es_protesis)
                    <li class="d-inline-flex align-items-center gap-1">
                        <i class="fa-solid fa-teeth-open text-warning" aria-hidden="true"></i> Prótesis
                    </li>
                @endif
                @if ($mostrarGuardas)
                    <li class="d-inline-flex align-items-center gap-1">
                        <x-guarda-icon class="guarda-tono" /> Aparatos ortopédicos
                    </li>
                @endif
            </ul>
        @endif
    </div>
</header>

@if ($citaConsulta)
    @include('pacientes.consulta.resumen')
@endif
@include('pacientes.consulta.historial-modal')

{{-- ===== ALERTAS GLOBALES (NUEVO) ===== --}}
@if(session('error'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    alert(@json(session('error')));
});
</script>
@endif


{{-- =========================
     SECCIÓN FIJA: ODONTOGRAMA PREMIUM
========================== --}}

<section class="card border-0 shadow-sm mb-4" aria-labelledby="odontograma-titulo">

<div class="card-header odontograma-encabezado">

    <div class="d-flex justify-content-between align-items-center">

        <h2 class="h5 mb-0" id="odontograma-titulo">
            <i class="fa-solid fa-teeth-open me-2 text-primary" aria-hidden="true"></i> Odontograma clínico
        </h2>

        <button type="button"
            class="btn btn-light btn-sm rounded-circle"
            data-bs-toggle="popover"
            data-bs-html="true"
            data-bs-placement="left"
            data-bs-content="
            <strong>Instrucciones:</strong><br>
            • Haga clic sobre un diente<br>
            • Seleccione el estado clínico<br>
            • Agregue observación opcional<br>
            • El historial se guarda automáticamente
            ">
            <i class="fa-solid fa-question"></i>
        </button>

    </div>
</div>

<div class="card-body bg-light bg-opacity-25">

    <div class="odontograma-scroll clinical-scroll p-2 bg-white rounded shadow-sm"
         role="region" aria-label="Odontograma interactivo" tabindex="0">
        @include('odontograma.svg', ['paciente' => $paciente])
    </div>
    <p class="odontograma-scroll-hint small text-muted mt-2 mb-0">Desliza para ver todos los dientes.</p>

    {{-- 🔹 LEYENDA PROFESIONAL --}}
    <div class="mt-3">
        <div class="text-muted small mb-2">
            <i class="fa-solid fa-circle-info me-1"></i>
            Estados del diente
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-2">
            <span class="badge bg-success px-3 py-2">
                <i class="fa-solid fa-check me-1"></i> Sano
            </span>
            <span class="badge bg-danger px-3 py-2">
                <i class="fa-solid fa-virus me-1"></i> Caries
            </span>
            <span class="badge bg-primary px-3 py-2">
                <i class="fa-solid fa-fill-drip me-1"></i> Obturado
            </span>
            <span class="badge bg-warning text-dark px-3 py-2">
                <i class="fa-solid fa-bandage me-1"></i> Endodoncia
            </span>
            <span class="badge bg-orange px-3 py-2" >
                <i class="fa-solid fa-tooth me-1"></i> Extracción indicada
            </span>
            <span class="badge bg-secondary px-3 py-2">
                <i class="fa-solid fa-xmark me-1"></i> Extraído
            </span>
        </div>
    </div>

</div>
</section>


{{-- =========================
        TABS INFERIORES
========================== --}}

<ul id="tratamientos-odontograma" class="nav nav-tabs tabs-premium clinical-tabs border-0" aria-label="Secciones del expediente dental">

<li class="nav-item">
<button class="nav-link {{ $galeriaClinica ? '' : 'active' }}" data-bs-toggle="tab" data-bs-target="#historia">
<i class="fa-solid fa-clock-rotate-left me-1"></i>
Historia Odontológica
</button>
</li>

<li class="nav-item">
<button class="nav-link" data-bs-toggle="tab" data-bs-target="#plan">
<i class="fa-solid fa-list-check me-1"></i>
Plan de Tratamiento
</button>
</li>

<li class="nav-item">
<button class="nav-link" data-bs-toggle="tab" data-bs-target="#pagos">
<i class="fa-solid fa-money-bill me-1"></i>
Pagos
</button>
</li>

<li class="nav-item">
<button class="nav-link" data-bs-toggle="tab" data-bs-target="#planes">
<i class="fa-solid fa-folder-open me-1"></i>
Planes Anteriores
</button>
</li>
@if($mostrarOrtodoncia)
<li class="nav-item">
    <button class="nav-link" id="ortodoncia-tab" data-bs-toggle="tab" data-bs-target="#ortodoncia">
        <x-ortodoncia-icon class="me-1 bg-transparent border-0 p-0" /> Ortodoncia
    </button>
</li>
@endif

@if($paciente->es_protesis == 1)
<li class="nav-item">
    <button class="nav-link"
            data-bs-toggle="tab"
            data-bs-target="#protesis">
        <i class="fa-solid fa-teeth-open me-1"></i>
        Prótesis
    </button>
</li>
@endif

@if ($mostrarGuardas)
    <li class="nav-item">
        <button class="nav-link" id="guardas-tab" data-bs-toggle="tab" data-bs-target="#guardas">
            <x-guarda-icon class="me-1 bg-transparent border-0 p-0" /> Aparatos ortopédicos
        </button>
    </li>
@endif

<li class="nav-item">
    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#limpiezas">
        <i class="fa-solid fa-spray-can-sparkles me-1"></i>
        Limpiezas
    </button>
</li>

<li class="nav-item">
    <a id="imagenes-tab" class="nav-link {{ $galeriaClinica ? 'active' : '' }}"
       href="{{ route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'imagenes', 'cita' => $citaConsulta?->id]) }}"
       data-bs-toggle="tab" data-bs-target="#imagenes" data-abrir-galeria>
        <i class="bi bi-images me-1" aria-hidden="true"></i> Imágenes clínicas
    </a>
</li>

</ul>

<div class="tab-content tab-content-premium p-2 p-sm-3">

<div id="imagenes" class="tab-pane fade {{ $galeriaClinica ? 'show active' : '' }}" role="tabpanel" aria-labelledby="imagenes-tab"
     data-galeria-clinica data-galeria-url="{{ route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'imagenes', 'cita' => $citaConsulta?->id]) }}">
    <p class="alert alert-danger" data-error-galeria role="alert" hidden></p>
    <div data-contenido-galeria>
        @if ($galeriaClinica)
            @include('pacientes.imagenes.index', $datosGaleria)
        @endif
    </div>
    <div class="modal fade" id="vistaImagenClinica" tabindex="-1" aria-labelledby="vista-imagen-titulo">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="vista-imagen-titulo">Imagen clínica</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body text-center bg-body-secondary">
                    <p data-estado-vista role="status" class="mb-0"></p>
                    <img class="img-fluid" style="max-height: 78vh" alt="" hidden>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ========= TAB 1 : HISTORIA PREMIUM ========= --}}
<div class="tab-pane fade {{ $galeriaClinica ? '' : 'show active' }}" id="historia">

{{-- 🔹 RESUMEN SUPERIOR --}}
<div class="row g-3 mb-3">

    <div class="col-12 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-2">
                <div class="text-muted small">Total Registros</div>
                <h5 class="fw-bold mb-0">
                    {{ $historiaOdonto->count() }}
                </h5>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-9">
        <input id="filtroDiente"
        class="form-control"
        placeholder="🔍 Filtrar por diente, estado u observación...">
    </div>

</div>


{{-- 🔹 TIMELINE + TABLA --}}
<div class="card border-0 shadow-sm">
<div class="card-header bg-info bg-opacity-25 py-2">
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">

    <div>
        <i class="fa-solid fa-tooth me-1"></i>
        Historia Odontológica
    </div>

    {{-- 🧾 MENÚ PDF EXPEDIENTE --}}
    <div class="dropdown">

        <button class="btn btn-danger btn-sm dropdown-toggle"
                data-bs-toggle="dropdown">

            <i class="fa-solid fa-file-pdf me-1"></i>
            Expediente PDF
        </button>

        <ul class="dropdown-menu dropdown-menu-end shadow">

            {{-- 👁 VER --}}
            <li>
                <a class="dropdown-item"
                   target="_blank"
                   href="{{ route('pacientes.odontograma.pdf', $paciente->id) }}?view=1">

                    <i class="fa-solid fa-eye me-2 text-primary"></i>
                    Ver documento
                </a>
            </li>

            {{-- ⬇ DESCARGAR --}}
            <li>
                <a class="dropdown-item"
                   href="{{ route('pacientes.odontograma.pdf', $paciente->id) }}">

                    <i class="fa-solid fa-download me-2 text-success"></i>
                    Descargar
                </a>
            </li>
        </ul>

    </div>

</div>
</div>


<div class="card-body p-0">

<div class="table-responsive clinical-scroll" role="region" aria-label="Historia odontológica" tabindex="0">
<table class="table table-hover align-middle mb-0">

<thead class="bg-light small">
<tr>
    <th class="ps-3">Fecha</th>
    <th>Diente</th>
    <th>Estado</th>
    <th>Observaciones</th>
</tr>
</thead>

<tbody>

@forelse($historiaOdonto as $h)

<tr class="fila-historia"
    data-diente="{{ $h->diente }}"
    data-estado="{{ $h->estado }}"
    data-obs="{{ $h->observaciones }}"
    style="cursor:pointer;">

<td class="ps-3">
    <div class="small fw-bold">
        {{ $h->created_at->format('d/m/Y') }}
    </div>
    <div class="text-muted" style="font-size:11px">
        {{ $h->created_at->format('H:i') }}
    </div>
</td>

<td>
    <span class="badge bg-secondary fs-6">
        {{ $h->diente }}
    </span>
</td>

<td>
    @include('pacientes.partials.estado-badge',
    ['estado'=>$h->estado])
</td>

<td class="small text-muted">
    {{ $h->observaciones ?? '—' }}
</td>

</tr>

@empty

<tr>
<td colspan="4" class="text-center py-4">
    <i class="fa-solid fa-notes-medical fs-1 text-muted mb-2"></i>
    <p class="text-muted mb-0">
        No hay registros en la historia odontológica
    </p>
</td>
</tr>

@endforelse

</tbody>
</table>
</div>

</div>
</div>

</div>



{{-- ========= MODAL ========= --}}
<div class="modal fade" id="modalDiente" tabindex="-1" aria-labelledby="tituloModalDiente">
<div class="modal-dialog modal-dialog-scrollable">
<div class="modal-content">

<form id="formDiente" method="POST"
action="{{ route('odontograma.guardar') }}">
@csrf

<input type="hidden" name="paciente_id"
value="{{ $paciente->id }}">

<input type="hidden" name="diente"
id="inputDiente">

<div class="modal-header bg-primary text-white">
<h5 id="tituloModalDiente" class="modal-title">Diente:
<span id="dienteSeleccionado"></span>
</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>

<div class="modal-body">
<div class="alert alert-warning" data-error-diente role="alert" hidden></div>

<label class="form-label" for="estadoDiente">Estado</label>
<select id="estadoDiente" name="estado" class="form-select">

<option value="sano">Sano</option>
<option value="caries">Caries</option>
<option value="obturado">Obturado</option>
<option value="endodoncia">Endodoncia</option>
<option value="extraccion">Extracción indicada</option>
<option value="extraido">Extraído</option>

</select>

<label class="form-label mt-2" for="observacionesDiente">Observaciones</label>
<textarea id="observacionesDiente"
name="observaciones"
class="form-control"></textarea>

</div>

<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
<button type="submit" class="btn btn-primary">
Guardar
</button>
</div>

</form>

</div>
</div>
</div>


{{-- ========= TAB 2 : PLAN PREMIUM ========= --}}
<div class="tab-pane fade" id="plan">

@if(!$plan)

    {{-- ===================== SIN PLAN ===================== --}}
    @if(count($dientesPlan) == 0)

<div class="card border-0 shadow-sm text-center p-4">
    <i class="fa-solid fa-tooth fa-2x text-primary mb-2"></i>
    <div class="fw-semibold">Plan de tratamiento no generado</div>
    <div class="small text-muted mt-1">
        Seleccione en el odontograma dientes con estado
        <strong>caries, obturado o endodoncia</strong>
        para crear el plan.
    </div>
</div>

    @else

    {{-- ===================== CREAR PLAN ===================== --}}

    <form method="POST" action="{{ route('plan.guardar') }}">
    @csrf

    <input type="hidden" name="paciente_id" value="{{ $paciente->id }}">

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2 d-flex flex-wrap gap-2 justify-content-between align-items-center">

            <div>
                <h6 class="mb-0">
                    <i class="fa-solid fa-list-check me-1"></i>
                    Configuración del plan
                </h6>
                <small class="text-muted">
                    Asigne tratamiento y precio a cada diente
                </small>
            </div>

            <button class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk me-1"></i>
                Guardar Plan
            </button>

        </div>
    </div>

    <div class="row g-3">

    @foreach($dientesPlan as $diente => $estado)

    <div class="col-12 col-md-6 col-lg-3">
    <div class="card h-100 border-0 shadow-sm hover-card">

        <div class="card-header py-2">

            <div class="d-flex justify-content-between align-items-center">

                <span class="fw-bold">
                    <i class="fa-solid fa-tooth me-1"></i>
                    {{ $diente }}
                </span>

                @include('pacientes.partials.estado-badge',
                ['estado'=>$estado])

            </div>

        </div>

        <div class="card-body">

            <label class="small text-muted">Tratamiento</label>

            <select name="items[{{ $diente }}][tratamiento]"
                class="form-select mb-2 tratamiento">

                <option value="">Seleccione</option>

                @foreach($catalogo[$estado] ?? [] as $opcion)
                <option value="{{ $opcion->nombre }}">
                    {{ $opcion->nombre }}
                </option>
                @endforeach

            </select>

            <label class="small text-muted">Precio</label>

            <input name="items[{{ $diente }}][precio_paciente]"
                class="form-control precio"
                placeholder="0.00">

        </div>

    </div>
    </div>

    @endforeach

    </div>

    </form>

    @endif



{{-- ===================== PLAN EXISTENTE ===================== --}}
@else

{{-- 🔹 HEADER + PROGRESO UNIFICADO --}}
@php
$totalItems = $plan->items->count();
$terminados = $plan->items->where('estatus','terminado')->count();

$avance = $totalItems > 0
    ? round(($terminados * 100) / $totalItems)
    : 0;
@endphp

<div class="card border-0 shadow-sm mb-3">

<div class="card-body py-2">

<div class="treatment-card-layout d-flex flex-wrap justify-content-between align-items-center mb-2">

    <div>
        <h6 class="mb-0">
            <i class="fa-solid fa-file-medical me-1 text-primary"></i>
            Plan de Tratamiento
        </h6>

        <small class="text-muted">
            Progreso del tratamiento del paciente
        </small>
    </div>

    <div class="treatment-actions d-flex flex-wrap align-items-center gap-2">

    @if($plan->aceptado)

<span class="badge bg-success">
    <i class="fa-solid fa-file-signature me-1"></i>
    Aceptado el {{ $plan->fecha_aceptacion->format('d/m/Y') }}
</span>

@else

<span class="badge bg-warning text-dark">
    <i class="fa-solid fa-triangle-exclamation me-1"></i>
    Pendiente de aceptación
</span>

@endif


        @if(!$plan->aceptado)

        <button class="btn btn-success btn-sm"
                onclick="new bootstrap.Modal(document.getElementById('modalFirmaPlan')).show()">

            <i class="fa-solid fa-pen me-1"></i>
            Aceptar plan
        </button>

        @else

        <span class="badge bg-success">
            <i class="fa-solid fa-check me-1"></i>
            Plan aceptado
        </span>

        @endif


        @include('pacientes.imagenes.acceso', ['claveImagen' => 'planes', 'registroImagen' => $plan])

        {{-- 🔴 BOTÓN PDF PLAN --}}
        <div class="dropdown">

            <button class="btn btn-danger btn-sm dropdown-toggle"
                    data-bs-toggle="dropdown">

                <i class="fa-solid fa-file-pdf me-1"></i>
                Plan PDF
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow">

                <li>
                    <a class="dropdown-item"
                       target="_blank"
                       href="{{ route('pacientes.plan.pdf', $paciente->id) }}?view=1">

                        <i class="fa-solid fa-eye me-2 text-primary"></i>
                        Ver documento
                    </a>
                </li>

                <li>
                    <a class="dropdown-item"
                       href="{{ route('pacientes.plan.pdf', $paciente->id) }}">

                        <i class="fa-solid fa-download me-2 text-success"></i>
                        Descargar
                    </a>
                </li>

            </ul>

        </div>

        {{-- BADGE PROGRESO --}}
        <span class="badge bg-light text-dark border">
            {{ $terminados }} / {{ $totalItems }} completados
        </span>

    </div>

</div>


    {{-- Barra de progreso --}}
    <div class="d-flex justify-content-between small mb-1">
        <span>Avance total</span>
        <span class="fw-bold">{{ $avance }}%</span>
    </div>

    <div class="progress" style="height:8px">
        <div class="progress-bar bg-success"
             style="width:{{ $avance }}%">
        </div>
    </div>
    @if(
    $plan->aceptado &&
    $terminados == $totalItems &&
    $totalItems > 0 &&
    $plan->saldo == 0
    )
    <form method="POST" action="{{ route('plan.finalizar') }}" class="mt-3">
    @csrf

    <input type="hidden" name="plan_id" value="{{ $plan->id }}">

    <button class="btn btn-danger w-100">
    <i class="fa-solid fa-flag-checkered me-1"></i>
    Finalizar Tratamiento
    </button>

    </form>

    @endif


</div>
</div>


{{-- 🔹 RESUMEN FINANCIERO (GRID 4) --}}
<div class="row mb-3 g-3">

<div class="col-md-3">
<div class="card border-0 shadow-sm h-100">
<div class="card-body">

<div class="small text-muted">Total</div>

<div class="fs-5 fw-bold text-primary">
${{ number_format($plan->total,2) }}
</div>

</div>
</div>
</div>


<div class="col-md-3">
<div class="card border-0 shadow-sm h-100">
<div class="card-body">

<div class="small text-muted">Pagado</div>

<div class="fs-5 fw-bold text-success">
${{ number_format($plan->pagado,2) }}
</div>

</div>
</div>
</div>


<div class="col-md-3">
<div class="card border-0 shadow-sm h-100">
<div class="card-body">

<div class="small text-muted">Saldo</div>

<div class="fs-5 fw-bold text-danger">
${{ number_format($plan->saldo,2) }}
</div>

</div>
</div>
</div>


<div class="col-md-3">
<div class="card border-0 shadow-sm h-100">
<div class="card-body d-flex align-items-center">

@if($plan->aceptado)
<button class="btn btn-success w-100"
onclick="new bootstrap.Modal(document.getElementById('modalPago')).show()">
@endif

<i class="fa-solid fa-money-bill me-1"></i>
Registrar Pago

</button>

</div>
</div>
</div>

</div>





{{-- 🔹 TARJETAS POR DIENTE --}}
<div class="row g-3">

@foreach($plan->items as $item)

<div class="col-12 col-md-6 col-lg-3">

<div class="card h-100 border-0 shadow-sm hover-card">

<div class="card-header py-2">

<div class="d-flex justify-content-between">

<span class="fw-bold">
{{ $item->diente }}
</span>

@if($item->estatus == 'terminado')
<span class="badge bg-success">Terminado</span>
@else
<span class="badge bg-warning">Pendiente</span>
@endif

</div>

</div>

<div class="card-body">

<div class="fw-bold mb-1">
{{ $item->tratamiento }}
</div>

<div class="text-primary mb-2">
${{ number_format($item->precio_paciente,2) }}
</div>


@if($plan->aceptado && $item->estatus != 'terminado')

<form method="POST"
action="{{ route('plan.item.terminar') }}">
@csrf

<input type="hidden"
name="item_id"
value="{{ $item->id }}">

<button class="btn btn-sm btn-outline-success w-100">
<i class="fa-solid fa-check me-1"></i>
Terminar tratamiento
</button>

</form>

@endif

</div>

</div>

</div>

@endforeach

</div>


@endif

</div>



@if($plan)
{{-- ===== MODAL FIRMA ===== --}}
<div class="modal fade" id="modalFirmaPlan" tabindex="-1" aria-labelledby="tituloModalFirmaPlan">
<div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
<div class="modal-content">

<form id="formFirmaPlan" method="POST"
      action="{{ route('plan.aceptar') }}">
@csrf

<input type="hidden" name="plan_id" value="{{ $plan->id }}">

<div class="modal-header bg-success text-white">
<h5 id="tituloModalFirmaPlan" class="modal-title">
<i class="fa-solid fa-file-signature me-1"></i>
Aceptación del Plan de Tratamiento
</h5>
</div>

<div class="modal-body">

<p class="small text-muted">
El paciente declara haber recibido información clara sobre el plan
de tratamiento propuesto y acepta voluntariamente su realización.
</p>

<div class="border rounded p-2 text-center">
    <canvas id="canvasFirmaPlan" class="signature-pad border rounded" aria-label="Firma del paciente">
    </canvas>
</div>

<button type="button"
        class="btn btn-warning btn-sm mt-2"
        id="limpiarFirmaPlan">
    <i class="fa-solid fa-trash me-1"></i>
    Limpiar firma
</button>

</div>

<div class="modal-footer">
<button type="button" class="btn btn-secondary"
        data-bs-dismiss="modal">
Cancelar
</button>

<button type="button" class="btn btn-success"
        id="guardarFirmaPlan">
<i class="fa-solid fa-check me-1"></i>
Aceptar y firmar
</button>
</div>

</form>

</div>
</div>
</div>

@endif


@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>

<script>
let signaturePadPlan;
let modalFirmaPlan = document.getElementById('modalFirmaPlan');

if (modalFirmaPlan) {

    modalFirmaPlan.addEventListener('shown.bs.modal', () => {
        const canvas = document.getElementById('canvasFirmaPlan');
        signaturePadPlan = window.createSignaturePad(canvas);
    });

    document.getElementById('limpiarFirmaPlan')
        .addEventListener('click', () => {
            signaturePadPlan.clear();
        });

    document.getElementById('guardarFirmaPlan')
        .addEventListener('click', () => {

            if (signaturePadPlan.isEmpty()) {
                alert('⚠ La firma del paciente es obligatoria');
                return;
            }

            const form = document.getElementById('formFirmaPlan');

            let input = form.elements.firma_paciente;
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'firma_paciente';
                form.appendChild(input);
            }
            input.value = signaturePadPlan.toDataURL('image/png');
            form.requestSubmit();
        });
}
</script>
@endpush


@if($plan)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {

    const modalPago = document.getElementById('modalPago');
    if (!modalPago) return;

    const formPago = modalPago.querySelector('form');
    const montoInput = document.getElementById('montoPago');
    const saldo = {{ $plan->saldo }};

    formPago.addEventListener('submit', function (e) {

        const monto = parseFloat(montoInput.value || 0);

        if (monto <= 0) {
            alert('⚠ El monto debe ser mayor a cero');
            montoInput.focus();
            e.preventDefault();
            return;
        }

        if (monto > saldo) {
            alert('⚠ El monto no puede ser mayor al saldo pendiente ($' + saldo.toFixed(2) + ')');
            montoInput.focus();
            e.preventDefault();
            return;
        }
    });

});
</script>
@endpush
@endif













{{-- ========= TAB 3 : PAGOS PREMIUM ========= --}}
<div class="tab-pane fade" id="pagos">

@if($plan)
{{-- 🔹 RESUMEN FINANCIERO --}}
<div class="row g-3 mb-4">

    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm payment-kpi">
            <div class="label">Total del plan</div>
            <div class="value text-primary">
                ${{ number_format($plan->total, 2) }}
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm payment-kpi">
            <div class="label">Monto pagado</div>
            <div class="value text-success">
                ${{ number_format($plan->pagos->sum('monto'), 2) }}
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm payment-kpi">
            <div class="label">Saldo pendiente</div>
            <div class="value text-danger">
                ${{ number_format($plan->saldo, 2) }}
            </div>
        </div>
    </div>

</div>

    {{-- 🔹 TABLA PREMIUM DE PAGOS --}}
    <div class="card border-0 shadow-sm">
 <div class="card-header bg-white py-3">
    <div class="payment-header">
        <div>
            <div class="fw-semibold">
                <i class="fa-solid fa-clock me-1 text-primary"></i>
                Historial de pagos
            </div>
            <div class="small text-muted">
                Movimientos financieros del plan activo
            </div>
        </div>
    </div>
</div>

        <div class="card-body p-0">

@if($plan->pagos->count() == 0)

<div class="payment-empty text-center">
    <i class="fa-solid fa-receipt fa-2x text-muted mb-2"></i>
    <div class="fw-semibold">Sin pagos registrados</div>
    <div class="small text-muted">
        Los pagos realizados aparecerán aquí automáticamente
    </div>
</div>

@else


<div class="table-responsive clinical-scroll" role="region" aria-label="Pagos del plan activo" tabindex="0">
<table class="table table-hover align-middle mb-0 table-payments">

    <thead class="bg-light">
        <tr>
            <th class="ps-3">Fecha</th>
            <th>Monto</th>
            <th>Método</th>
            <th>Nota</th>
        </tr>
    </thead>

    <tbody>

    @foreach($plan->pagos->sortByDesc('created_at') as $p)
    <tr>

        <td class="ps-3">
            <div class="fw-semibold">
                {{ $p->created_at->format('d/m/Y') }}
            </div>
            <div class="text-muted small">
                {{ $p->created_at->format('H:i') }}
            </div>
        </td>

        <td class="fw-bold text-success">
            ${{ number_format($p->monto, 2) }}
        </td>

        <td>
            @php
                $color = match($p->metodo) {
                    'Efectivo' => 'success',
                    'Tarjeta' => 'primary',
                    'Transferencia' => 'info',
                    default => 'secondary'
                };
            @endphp

            <span class="badge rounded-pill bg-{{ $color }}">
                {{ $p->metodo }}
            </span>
        </td>

        <td class="text-muted small">
            {{ $p->nota ?? '—' }}
        </td>

    </tr>
    @endforeach

    </tbody>
</table>
</div>
@endif


        </div>
    </div>

@else

<div class="card border-0 shadow-sm text-center p-4">
    <i class="fa-solid fa-lock fa-2x text-warning mb-2"></i>
    <div class="fw-semibold">Pagos no disponibles</div>
    <div class="small text-muted mt-1">
        Para registrar pagos es necesario que el plan de tratamiento
        esté generado y aceptado.
    </div>
</div>

@endif

</div>



{{-- ===== MODAL PAGOS ===== --}}
@if($plan)
<div class="modal fade" id="modalPago">
<div class="modal-dialog modal-dialog-scrollable">
<div class="modal-content">

<form method="POST" action="{{ route('plan.pago') }}">
@csrf

<input type="hidden" name="plan_id" value="{{ $plan->id }}">

<div class="modal-header bg-success text-white">
<h5 class="modal-title">
<i class="fa-solid fa-cash-register me-1"></i>
Registrar Pago
</h5>
</div>

<div class="modal-body">

<label class="small text-muted">Monto</label>
<input name="monto" id="montoPago" class="form-control mb-2" required>

<label class="small text-muted">Método</label>
<select name="metodo" class="form-select mb-2">
<option>Efectivo</option>
<option>Tarjeta</option>
<option>Transferencia</option>
</select>

<label class="small text-muted">Nota</label>
<textarea name="nota" class="form-control"></textarea>

</div>

<div class="modal-footer">
<button class="btn btn-success">
Guardar Pago
</button>
</div>

</form>

</div>
</div>
</div>
@endif















{{-- ========= TAB 4 : HISTORIAL ========= --}}
<div class="tab-pane fade" id="planes">
@if($planes->count() == 0)

<div class="card border-0 shadow-sm text-center p-4">
    <i class="fa-solid fa-folder-open fa-2x text-secondary mb-2"></i>
    <div class="fw-semibold">Sin registros disponibles</div>
    <div class="small text-muted mt-1">
        Aún no existen registros para mostrar en esta sección.
    </div>
</div>

@else

@foreach($planes as $p)

<div class="card border-0 shadow-sm mb-4">

    {{-- HEADER --}}
    @php
        $color = match($p->estatus) {
            'pendiente' => 'secondary',
            'aceptado' => 'warning',
            'en_proceso' => 'primary',
            'finalizado' => 'success',
            default => 'dark'
        };
    @endphp

    <div class="card-body pb-2">

        <div class="plan-header mb-3">

            <div>
                <div class="fw-semibold">
                    <i class="fa-solid fa-file-medical me-1 text-primary"></i>
                    Plan #{{ $p->id }}
                </div>
                <div class="plan-meta">
                    Creado el {{ $p->created_at->format('d/m/Y') }}
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="badge badge-plan bg-{{ $color }}">
                    {{ strtoupper(str_replace('_',' ', $p->estatus)) }}
                </span>

                @include('pacientes.imagenes.acceso', ['claveImagen' => 'planes', 'registroImagen' => $p])
                <a target="_blank"
                   href="{{ route('pacientes.plan.pdf', $paciente->id) }}?plan={{ $p->id }}"
                   class="btn btn-sm btn-outline-danger">
                    <i class="fa-solid fa-file-pdf"></i>
                </a>
                
            </div>

        </div>

        {{-- KPIs --}}
        <div class="row g-3 mb-3">

            <div class="col-md-4">
                <div class="plan-kpi">
                    <div class="label">Total del plan</div>
                    <div class="value">
                        ${{ number_format($p->total,2) }}
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="plan-kpi">
                    <div class="label">Pagado</div>
                    <div class="value text-success">
                        ${{ number_format($p->pagado,2) }}
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="plan-kpi">
                    <div class="label">Saldo</div>
                    <div class="value text-danger">
                        ${{ number_format($p->saldo,2) }}
                    </div>
                </div>
            </div>

        </div>

        {{-- ITEMS --}}
        <div class="table-responsive mb-3 clinical-scroll" role="region" aria-label="Tratamientos del plan anterior" tabindex="0">
            <table class="table table-sm table-hover align-middle">

                <thead class="bg-light">
                <tr>
                    <th>Diente</th>
                    <th>Tratamiento</th>
                    <th>Precio</th>
                    <th>Estatus</th>
                </tr>
                </thead>

                <tbody>
                @foreach($p->items as $i)
                <tr>
                    <td class="fw-semibold">{{ $i->diente }}</td>
                    <td>{{ $i->tratamiento }}</td>
                    <td>${{ number_format($i->precio_paciente,2) }}</td>
                    <td>
                        <span class="badge bg-{{ $i->estatus == 'terminado' ? 'success' : 'warning' }}">
                            {{ ucfirst($i->estatus) }}
                        </span>
                    </td>
                </tr>
                @endforeach
                </tbody>

            </table>
        </div>

        {{-- PAGOS --}}
        @if($p->pagos->count())
        <hr>

        <div class="fw-semibold mb-2">
            <i class="fa-solid fa-money-bill text-success me-1"></i>
            Historial de pagos
        </div>

        <div class="table-responsive clinical-scroll" role="region" aria-label="Pagos del plan anterior" tabindex="0">
            <table class="table table-sm align-middle">

                <thead class="bg-light">
                <tr>
                    <th>Fecha</th>
                    <th>Monto</th>
                    <th>Método</th>
                    <th>Nota</th>
                </tr>
                </thead>

                <tbody>
                @foreach($p->pagos as $pago)
                <tr>
                    <td>{{ $pago->created_at->format('d/m/Y') }}</td>
                    <td class="text-success fw-semibold">
                        ${{ number_format($pago->monto,2) }}
                    </td>
                    <td>{{ ucfirst($pago->metodo) }}</td>
                    <td class="text-muted">{{ $pago->nota ?? '—' }}</td>
                </tr>
                @endforeach
                </tbody>

            </table>
        </div>
        @endif

    </div>
</div>

@endforeach


@endif

</div>



@if ($mostrarOrtodoncia)
    <div class="tab-pane fade" id="ortodoncia" role="tabpanel" aria-labelledby="ortodoncia-tab">
        @include('pacientes.ortodoncia.index')
    </div>
@endif

{{-- ========= TAB 6 : PRÓTESIS ========= --}}
@if($paciente->es_protesis == 1)
<div class="tab-pane fade" id="protesis">

    @include('pacientes.protesis.index')

</div>
@endif

{{-- ========= TAB 7 : LIMPIEZAS ========= --}}
<div class="tab-pane fade" id="limpiezas">
    @include('pacientes.limpiezas.index')
</div>

@if ($mostrarGuardas)
    <div class="tab-pane fade" id="guardas" role="tabpanel" aria-labelledby="guardas-tab">
        @include('pacientes.guardas.index')
    </div>

    @if (request('tab') === 'guardas' || $errors->nuevaGuarda->any() || session('guarda_seguimiento') || $errors->has('cierre'))
        @push('scripts')
            <script>
                bootstrap.Tab.getOrCreateInstance(document.getElementById('guardas-tab')).show();
                @if ($errors->nuevaGuarda->any() && !$errors->nuevaGuarda->has('guarda_activo'))
                    const altaGuarda = document.getElementById('modalNuevoGuarda');
                    if (altaGuarda) bootstrap.Modal.getOrCreateInstance(altaGuarda).show();
                @else
                    const seguimientoGuarda = document.querySelector('[data-seguimiento-seleccionado]');
                    if (seguimientoGuarda) bootstrap.Modal.getOrCreateInstance(seguimientoGuarda).show();
                @endif
            </script>
        @endpush
    @endif
@endif

@if (in_array(request('tab'), ['protesis', 'limpiezas'], true))
    @push('scripts')
        <script>
            {
                const tratamientoTab = document.querySelector('[data-bs-target="#' + @js(request('tab')) + '"]');
                if (tratamientoTab) bootstrap.Tab.getOrCreateInstance(tratamientoTab).show();
            }
        </script>
    @endpush
@endif

@endsection
