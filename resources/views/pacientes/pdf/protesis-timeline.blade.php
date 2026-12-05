<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">

<style>
@page {
    margin: 15px 20px;
}

body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 10px;
    color: #222;
    line-height: 1.15;
}

.formato {
    border: 2px solid #0d6efd;
    padding: 10px;
    border-radius: 8px;
}

/* ===== TITULOS ===== */
h2 { font-size: 13px; margin-bottom: 3px; }
h3 { font-size: 12px; margin-bottom: 4px; color:#0d6efd; }

/* ===== SECCIONES ===== */
.section {
    margin-bottom: 8px;
}

/* ===== TEXTO ===== */
.text-muted {
    color: #555;
    font-size: 9px;
}

/* ===== BADGES ===== */
.badge {
    display: inline-block;
    padding: 2px 6px;
    font-size: 8.5px;
    border-radius: 10px;
    background: #cfe2ff;
    color: #0d6efd;
    font-weight: bold;
}

/* ===== TIMELINE ===== */
.timeline {
    border-left: 2px solid #0d6efd;
    padding-left: 12px;
    margin-top: 6px;
}

.timeline-item {
    margin-bottom: 10px;
}

.timeline-detail {
    position: relative;
}

.timeline-divider {
    border: none;
    border-top: 1px solid #bbb;
    margin: 10px 0;
}

.timeline-detail::before {
    content: '';
    position: absolute;
    left: -8px;
    top: 3px;
    width: 6px;
    height: 6px;
    background: #0d6efd;
    border-radius: 50%;
}

/* ===== EVITAR CORTES ===== */
* {
    page-break-inside: avoid;
}
</style>
</head>

<body>

<div class="formato">

<!-- ===== ENCABEZADO ===== -->
@include('pacientes.pdf.encabezado-clinico')
<hr>

<!-- ===== TITULO ===== -->
<div class="section" style="text-align:center;">
    <h3 style="color:#0d6efd;">TIMELINE CLÍNICO DE PROTESIS</h3>
</div>

<hr>

<!-- ===== PACIENTE ===== -->
<div class="section">
    <strong>Paciente:</strong> {{ $paciente->nombre }}<br>
    <strong>Edad:</strong> {{ $paciente->edad ?? '—' }}<br>
</div>

<hr>

<!-- ===== PRÓTESIS ===== -->
<div class="section">
    <strong>Tipo de Prótesis:</strong> {{ ucfirst($protesis->tipo) }}<br>
    <strong>Zona:</strong> {{ $protesis->zona ?? '—' }}<br>
    <strong>Inicio:</strong> {{ $protesis->fecha_inicio->format('d/m/Y') }}<br>
    <strong>Finalización:</strong> {{ $protesis->fecha_termino?->format('d/m/Y') ?? '—' }}<br>
    @if($protesis->observaciones)
        <strong>Observaciones:</strong> {{ $protesis->observaciones }}
    @endif
</div>

<hr>

<!-- ===== TIMELINE ===== -->
<div class="section">
<h3>Seguimiento Clínico</h3>

<div class="timeline">
@forelse($protesis->seguimientos as $seguimiento)
    <div class="timeline-item">
        <table style="width:100%;border:none;border-collapse:collapse;">
            <tr>
                <td style="width:75%;vertical-align:top;border:none;padding-right:10px;">
                    <div class="timeline-detail">
                        <span class="badge">
                            <strong>Etapa:</strong>
                            {{ \App\Models\ProtesisSeguimiento::ETAPAS[$seguimiento->tipo_evento] ?? ucfirst($seguimiento->tipo_evento) }}
                        </span>
                        <div>
                            <strong>Fecha:</strong> {{ $seguimiento->fecha->format('d/m/Y') }}
                        </div>
                        <div>
                            <strong>Pago realizado:</strong> ${{ number_format($seguimiento->pago, 2) }}
                        </div>
                        @if($seguimiento->descripcion)
                            <div>
                                <strong>Observaciones:</strong> {{ $seguimiento->descripcion }}
                            </div>
                        @endif
                    </div>
                </td>
                <td style="width:25%;border:none;text-align:center;vertical-align:top;">
                    @if($seguimiento->firma)
                        <strong style="font-size:9px;">Firma de conformidad</strong>
                        <br><br>
                        <img src="{{ $seguimiento->firma }}" alt="Firma de conformidad"
                             style="width:120px;height:auto;border:1px solid #bbb;padding:4px;border-radius:4px;">
                    @endif
                </td>
            </tr>
        </table>
        @unless($loop->last)
            <hr class="timeline-divider">
        @endunless
    </div>
@empty
    <p class="text-muted">No hay registros de seguimiento.</p>
@endforelse
</div>
</div>

@include('pacientes.pdf.aviso-clinico')

</div>
</body>
</html>
