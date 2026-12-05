<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 15px 20px; }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
            line-height: 1.35;
        }

        .formato { border: 2px solid #0d6efd; border-radius: 8px; padding: 10px; }
        h1 { color: #0d6efd; font-size: 14px; text-align: center; }
        h2 { font-size: 13px; }
        h3 { color: #0d6efd; font-size: 12px; margin: 10px 0 6px; page-break-after: avoid; }
        hr { border: 0; border-top: 1px solid #bbb; }
        p { margin: 4px 0; }
        dl { margin: 6px 0 12px; }
        dt { font-weight: bold; page-break-after: avoid; }
        dd { margin: 0 0 7px; }
        .texto, .nota dd { white-space: pre-line; overflow-wrap: break-word; }
        .firma { text-align: center; color: #555; page-break-inside: avoid; }
        .firma img { max-width: 170px; max-height: 65px; }
    </style>
</head>
<body>
<div class="formato">
    @include('pacientes.pdf.encabezado-clinico')
    <hr>
    <h1>REGISTRO CLÍNICO DE LA CITA</h1>
    <hr>

    <h3>Datos de la cita</h3>
    <dl>
        <dt>Paciente</dt>
        <dd>{{ $cita->paciente->nombre }}</dd>
        <dt>Fecha y hora</dt>
        <dd>{{ $cita->fecha_hora->format('d/m/Y · H:i') }}</dd>
        <dt>Estado</dt>
        <dd>Atendida</dd>
        <dt>Motivo</dt>
        <dd class="texto">{{ $cita->motivo }}</dd>
        <dt>Observaciones</dt>
        <dd class="texto">{{ $cita->observaciones ?: 'Sin observaciones' }}</dd>
    </dl>

    <hr>
    <h3>Nota clínica</h3>
    <dl class="nota">
        @include('citas.datos-evolucion', ['evolucion' => $cita->evolucion])
    </dl>

    <div class="firma">
        <hr>
        <p><strong>Firma del paciente</strong></p>
        @if ($cita->evolucion->firma)
            <img src="{{ $cita->evolucion->firma->firma_base64 }}" alt="Firma del paciente">
        @else
            <p>Sin firma registrada</p>
        @endif
    </div>

    @php
        $seguimientos = array_filter(\App\Models\Cita::SEGUIMIENTOS, fn ($tipo) => $cita->{$tipo.'_count'} > 0, ARRAY_FILTER_USE_KEY);
    @endphp

    @if ($seguimientos)
        <hr>
        <h3>Seguimientos vinculados a la cita</h3>
        @foreach ($seguimientos as $tipo => $nombre)
            <p>{{ $nombre }}: {{ $cita->{$tipo.'_count'} }}</p>
        @endforeach
    @endif

    @include('pacientes.pdf.aviso-clinico')
</div>
</body>
</html>
