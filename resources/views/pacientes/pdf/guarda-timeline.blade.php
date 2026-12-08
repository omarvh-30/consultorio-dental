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
.timeline-item {
    page-break-inside: avoid;
}
.observaciones { overflow-wrap: break-word; white-space: pre-wrap; }
</style>
</head>
<body>
<div class="formato">
    @include('pacientes.pdf.encabezado-clinico')
    <hr>
    <div class="section" style="text-align:center;">
        <h3>SEGUIMIENTO CLÍNICO DE APARATO ORTOPÉDICO</h3>
    </div>
    <hr>
    <div class="section">
        <strong>Paciente:</strong> {{ $guarda->paciente->nombre }}<br>
        <strong>Aparato:</strong> {{ $guarda->nombre_aparato }}<br>
        @if ($guarda->arcada())
            <strong>Arcada:</strong> {{ $guarda->arcada() }}<br>
        @endif
        <strong>Inicio:</strong> {{ $guarda->fecha_inicio->format('d/m/Y') }}<br>
        <strong>Finalización:</strong> {{ $guarda->fecha_termino?->format('d/m/Y') ?? 'En proceso' }}<br>
        @if ($guarda->observaciones)
            <div class="observaciones"><strong>Observaciones generales:</strong> {{ $guarda->observaciones }}</div>
        @endif
    </div>
    <hr>
    <div class="section">
        <strong>Costo total:</strong> ${{ number_format((float) $guarda->costo_total, 2) }}<br>
        <strong>Abonado al aparato:</strong> ${{ number_format($guarda->abonado()->toFloat(), 2) }}<br>
        <strong>Saldo pendiente:</strong> ${{ number_format($guarda->saldo()->toFloat(), 2) }}<br>
        <strong>Cobrado en revisiones:</strong> ${{ number_format($guarda->cobradoEnRevisiones()->toFloat(), 2) }}
    </div>
    <hr>
    <div class="section">
        <h3>Seguimiento clínico</h3>
        <div class="timeline">
            @forelse ($guarda->seguimientos as $paso)
                <div class="timeline-item">
                    <table style="width:100%;border:none;border-collapse:collapse;table-layout:fixed;">
                        <tr>
                            <td style="width:75%;vertical-align:top;border:none;padding-right:10px;">
                                <div class="timeline-detail">
                                    <span class="badge">{{ \App\Models\GuardaSeguimiento::TIPOS[$paso->tipo] }}</span>
                                    <div><strong>Fecha:</strong> {{ $paso->fecha->format('d/m/Y') }}</div>
                                    @if ($paso->fecha_programada)
                                        <div><strong>Fecha programada:</strong> {{ $paso->fecha_programada->format('d/m/Y') }}</div>
                                    @endif
                                    <div>
                                        <strong>{{ $paso->tipo === 'revision' ? 'Cobro de revisión' : 'Abono al aparato' }}:</strong>
                                        ${{ number_format((float) $paso->importe, 2) }}
                                    </div>
                                    @if ($paso->observaciones)
                                        <div class="observaciones"><strong>Observaciones:</strong> {{ $paso->observaciones }}</div>
                                    @endif
                                </div>
                            </td>
                            <td style="width:25%;border:none;text-align:center;vertical-align:top;">
                                <strong style="font-size:9px;">Firma de conformidad</strong><br><br>
                                <img src="{{ $paso->firma }}" alt="Firma de conformidad"
                                     style="max-width:120px;max-height:85px;border:1px solid #bbb;padding:4px;border-radius:4px;">
                            </td>
                        </tr>
                    </table>
                    <hr class="timeline-divider">
                </div>
            @empty
                <p class="text-muted">Aún no hay seguimientos registrados.</p>
            @endforelse
        </div>
    </div>
    @include('pacientes.pdf.aviso-clinico')
</div>
</body>
</html>
