<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $tituloPdf }}</title>
    <style>
        @page { margin: 170pt 58pt 55pt; }
        body { margin: 0; color: #202938; font-family: "DejaVu Sans", sans-serif; font-size: 11px; }
        .marco-clinico { position: fixed; top: -141pt; right: -21pt; bottom: -26pt; left: -21pt; border: 1pt solid #0d6efd; }
        .encabezado-pdf { position: fixed; top: -125pt; right: 0; left: 0; height: 115pt; border-bottom: 1px solid #ced4da; font-size: 11px; line-height: normal; }
        .encabezado-pdf table { border: none; font-size: inherit; }
        .encabezado-pdf td { padding: 1px; }
        .encabezado-pdf h2 { margin: 0 0 6pt; font-size: 1.5em; }
        .encabezado-pdf p { margin: 0; }
        .encabezado-pdf h1 { color: #0d6efd; font-size: 19px; text-align: center; margin: 7pt 0 3pt; }
        .encabezado-pdf .previa { text-align: center; color: #64748b; margin: 2pt 0 0; font-size: 9px; }
        h3 { page-break-after: avoid; }
        hr { border: 0; border-top: 1px solid #ced4da; }
        thead { display: table-header-group; }
        .timeline-item { page-break-inside: avoid; }
        .texto-extenso { white-space: pre-wrap; overflow-wrap: break-word; }
        @yield('estilos')
    </style>
</head>
<body>
    <div class="marco-clinico"></div>
    <header class="encabezado-pdf">
        @include('pacientes.pdf.encabezado-clinico', ['fecha' => $fecha ?? now(), 'formatoFecha' => $formatoFechaPdf ?? 'd/m/Y'])
        <h1>{{ $tituloPdf }}</h1>
        @if ($vistaPreviaPdf ?? false)
            <p class="previa">Vista previa · Pendiente de firma</p>
        @endif
    </header>
    <main>
        @yield('documento')
    </main>
</body>
</html>
