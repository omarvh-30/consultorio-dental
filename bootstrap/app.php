<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\RespuestaFormularioClinico;
use App\Support\ConexionMySql;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureActiveAccount::class, RespuestaFormularioClinico::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['firma', 'firma_base64', 'firma_paciente']);

        $exceptions->render(function (\PDOException $error, Request $request) {
            if (! ConexionMySql::interrumpida($error)) {
                return null;
            }

            $headers = ['Retry-After' => '3', 'Cache-Control' => 'no-store'];

            return $request->expectsJson()
                ? response()->json([
                    'message' => 'La base de datos está temporalmente fuera de servicio.',
                    'codigo' => 'mysql_no_disponible',
                ], 503, $headers)
                : response()->view('errors.conexion', ['puedeRecargar' => $request->isMethodSafe()], 503, $headers);
        });
    })->create();
