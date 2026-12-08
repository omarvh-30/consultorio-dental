<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RespuestaFormularioClinico
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->header('X-Formulario-Usuario');
        if (!$request->isMethodSafe() && $usuario !== null && $usuario !== (string) $request->user()?->getKey()) {
            return response()->json(['message' => 'La sesión cambió.'], 401);
        }

        $response = $next($request);

        if ($request->isMethodSafe() || $request->header('X-Formulario-Clinico') !== '1' || !$response instanceof RedirectResponse) {
            return $response;
        }

        $session = $request->session();
        $flash = $session->get('_flash.new', []);
        $errors = in_array('errors', $flash, true) ? $session->get('errors') : null;
        $message = in_array('error', $flash, true) ? $session->get('error') : null;

        if ($errors || $message) {
            $session->forget(['errors', 'error', '_old_input']);

            return response()->json([
                'message' => $message ?? 'Revisa la información antes de guardar.',
                'errors' => collect($errors?->getBags() ?? [])->flatMap(fn ($bag) => $bag->getMessages())->all(),
            ], 422);
        }

        return response()->json(['redireccion' => $response->getTargetUrl()])->header('Cache-Control', 'no-store');
    }
}
