<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AgendaSuscripcionController extends Controller
{
    public function activar(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        $usuario->agenda_token = bin2hex(random_bytes(32));
        $usuario->save();

        return to_route('citas.calendario')->with('mostrar_agenda_iphone', true);
    }

    public function revocar(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        $usuario->agenda_token = null;
        $usuario->save();

        return to_route('citas.calendario')->with('success', 'Se desactivó el enlace de la agenda.');
    }

    public function calendario(string $usuario, string $token): Response
    {
        $cuenta = User::query()->whereKey($usuario)->where('is_active', true)->first(['id', 'agenda_token']);
        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        if (! $cuenta?->agenda_token || ! hash_equals($cuenta->agenda_token, $token)) {
            return response('', 404, $headers);
        }

        $lineas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Consultorio Dental//Agenda de citas//ES',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:Agenda del consultorio',
        ];

        $citas = Cita::query()
            ->where('estado', 'programada')
            ->where('fecha_hora', '>=', today())
            ->orderBy('fecha_hora')
            ->get(['id', 'fecha_hora', 'created_at', 'updated_at']);
        $formato = 'Ymd\THis\Z';

        foreach ($citas as $cita) {
            $uid = substr(hash_hmac('sha256', (string) $cita->id, $token), 0, 40);
            $inicio = $cita->fecha_hora->utc();
            $actualizada = ($cita->updated_at ?? $cita->created_at ?? $cita->fecha_hora)->utc();

            array_push(
                $lineas,
                'BEGIN:VEVENT',
                "UID:{$uid}@consultorio-dental",
                'DTSTAMP:'.$actualizada->format($formato),
                'DTSTART:'.$inicio->format($formato),
                'DURATION:PT30M',
                'SUMMARY:Cita del consultorio',
                'CLASS:PRIVATE',
                'END:VEVENT',
            );
        }

        $lineas[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lineas)."\r\n", 200, $headers + [
            'Content-Type' => 'text/calendar; charset=utf-8',
        ]);
    }
}
