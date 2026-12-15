<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AgendaSuscripcionController extends Controller
{
    private const CABECERAS = [
        'Cache-Control' => 'private, no-store',
        'X-Robots-Tag' => 'noindex, nofollow',
    ];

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

        if (! $cuenta?->agenda_token || ! hash_equals($cuenta->agenda_token, $token)) {
            return response('', 404, self::CABECERAS);
        }

        return $this->archivo($token);
    }

    public function activarDetalles(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        if ($usuario->agenda_clave === null) {
            $datos = $request->validate(
                ['clave_suscripcion' => ['nullable', 'string', 'min:16', 'max:128', 'regex:/\A[ -~]+\z/']],
                [
                    'clave_suscripcion.min' => 'Usa al menos 16 caracteres.',
                    'clave_suscripcion.max' => 'Usa un máximo de 128 caracteres.',
                    'clave_suscripcion.regex' => 'Usa letras sin acentos, números, espacios o signos comunes.',
                ],
            );
            $usuario->agenda_clave = $datos['clave_suscripcion'] ?? bin2hex(random_bytes(20));
            $usuario->save();
        }

        return to_route('citas.calendario')->with('mostrar_agenda_iphone', true);
    }

    public function revocarDetalles(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        $usuario->agenda_clave = null;
        $usuario->save();

        return to_route('citas.calendario')->with('success', 'Se desactivó la agenda con detalles.');
    }

    public function calendarioConDetalles(Request $request, string $usuario): Response
    {
        $cuenta = User::query()->whereKey($usuario)->where('is_active', true)->first(['id', 'agenda_clave']);
        $clave = $cuenta?->agenda_clave;

        if (! $clave || $request->getUser() !== 'agenda' || ! hash_equals($clave, (string) $request->getPassword())) {
            return response('', 401, self::CABECERAS + [
                'WWW-Authenticate' => 'Basic realm="Agenda del consultorio"',
            ]);
        }

        $claveEventos = hash_hmac('sha256', 'agenda-privada:'.$usuario, config('app.key'));

        return $this->archivo($claveEventos, conDetalles: true);
    }

    private function archivo(string $clave, bool $conDetalles = false): Response
    {
        $lineas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Consultorio Dental//Agenda de citas//ES',
            'CALSCALE:GREGORIAN',
            $conDetalles ? 'X-WR-CALNAME:Agenda del consultorio con detalles' : 'X-WR-CALNAME:Agenda del consultorio',
            'REFRESH-INTERVAL;VALUE=DURATION:PT15M',
        ];

        $consulta = Cita::query()
            ->orderBy('fecha_hora')
            ->orderBy('id')
            ->select('id', 'fecha_hora', 'created_at', 'updated_at');
        if ($conDetalles) {
            $consulta->whereIn('estado', array_keys(Cita::ESTADOS))
                ->addSelect('paciente_id', 'motivo', 'estado')
                ->with(['paciente:id,nombre,grupo_paciente_id', 'paciente.grupo:id,nombre']);
        } else {
            $consulta->where('estado', 'programada')->where('fecha_hora', '>=', today());
        }

        $formato = 'Ymd\THis\Z';

        foreach ($consulta->get() as $cita) {
            $uid = substr(hash_hmac('sha256', (string) $cita->id, $clave), 0, 40);
            $inicio = $cita->fecha_hora->utc();
            $actualizada = ($cita->updated_at ?? $cita->created_at ?? $cita->fecha_hora)->utc();
            array_push(
                $lineas,
                'BEGIN:VEVENT',
                "UID:{$uid}@consultorio-dental",
                'DTSTAMP:'.$actualizada->format($formato),
                'LAST-MODIFIED:'.$actualizada->format($formato),
                'DTSTART:'.$inicio->format($formato),
                'DURATION:PT30M',
                'CLASS:PRIVATE',
            );
            if ($conDetalles) {
                $nombre = $cita->paciente?->nombre ?? 'Paciente';
                $grupo = $cita->paciente?->grupo?->nombre ?? 'Sin grupo';
                $estado = Cita::ESTADOS[$cita->estado];

                $lineas[] = $this->textoIcs('SUMMARY', "$nombre — $grupo — $estado");
                if (filled($cita->motivo)) {
                    $lineas[] = $this->textoIcs('DESCRIPTION', $cita->motivo);
                }
                if ($cita->estado !== 'programada') {
                    $lineas[] = 'TRANSP:TRANSPARENT';
                }
            } else {
                $lineas[] = 'SUMMARY:Cita del consultorio';
            }
            $lineas[] = 'END:VEVENT';
        }

        $lineas[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lineas)."\r\n", 200, self::CABECERAS + [
            'Content-Type' => 'text/calendar; charset=utf-8',
        ]);
    }

    private function textoIcs(string $propiedad, string $valor): string
    {
        $texto = $propiedad.':'.strtr($valor, ["\\" => "\\\\", "\r\n" => '\\n', "\r" => '\\n', "\n" => '\\n', ';' => '\\;', ',' => '\\,']);
        $lineas = [];

        while (strlen($texto) > 75) {
            $linea = mb_strcut($texto, 0, 75, 'UTF-8');
            $lineas[] = $linea;
            $texto = ' '.substr($texto, strlen($linea));
        }

        return implode("\r\n", [...$lineas, $texto]);
    }
}
