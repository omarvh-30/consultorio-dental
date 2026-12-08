<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Conexión temporalmente interrumpida | Consultorio Dental</title>
    <style>
        :root { color-scheme: light dark; }
        body { display: grid; place-items: center; margin: 0; min-height: 100vh; padding: 1.25rem; box-sizing: border-box; font: 1rem/1.55 system-ui, sans-serif; }
        main { width: min(100%, 34rem); padding: clamp(1.25rem, 5vw, 2.5rem); box-sizing: border-box; border: 1px solid GrayText; border-radius: 1rem; }
        h1 { margin: 0; font-size: clamp(1.4rem, 4vw, 1.8rem); line-height: 1.2; }
        a { display: inline-block; padding: .55rem .9rem; border: 1px solid currentColor; border-radius: .5rem; font-weight: 600; }
    </style>
</head>
<body>
    <main>
        <h1>Conexión temporalmente interrumpida</h1>
        @if ($puedeRecargar)
            <p>El consultorio no pudo conectarse a la base de datos. Espera unos segundos y vuelve a cargar la página.</p>
            <a href="">Volver a intentar</a>
        @else
            <p>No pudimos confirmar esta operación. Cuando se restablezca la conexión, revisa si tus cambios se guardaron antes de enviarlos de nuevo.</p>
            <a href="{{ route('dashboard') }}">Ir al panel</a>
        @endif
    </main>
</body>
</html>
