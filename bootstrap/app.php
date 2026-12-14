<?php

use App\Http\Controllers\AgendaSuscripcionController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\RespuestaFormularioClinico;
use App\Support\ConexionMySql;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\ErrorHandler\Error\FatalError;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::get('agenda/iphone/{usuario}/privada.ics', [AgendaSuscripcionController::class, 'calendarioConDetalles'])
                ->whereNumber('usuario')
                ->name('citas.suscripcion.archivo.detalles');
            Route::get('agenda/iphone/{usuario}/{token}.ics', [AgendaSuscripcionController::class, 'calendario'])
                ->whereNumber('usuario')
                ->where('token', '[a-f0-9]{64}')
                ->name('citas.suscripcion.archivo');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureActiveAccount::class, RespuestaFormularioClinico::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['firma', 'firma_base64', 'firma_paciente', 'clave_suscripcion']);

        $exceptions->report(function (FatalError $error): void {
            if (str_contains($error->getMessage(), 'Maximum execution time')) {
                $request = request();

                Log::channel('stderr')->error('PHP alcanzó el límite de ejecución.', [
                    'metodo' => $request->method(),
                    'ruta' => $request->route()?->getName() ?? $request->route()?->uri(),
                    'accion' => $request->route()?->getActionName(),
                    'archivo' => basename($error->getFile()),
                    'linea' => $error->getLine(),
                ]);
            }
        });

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
