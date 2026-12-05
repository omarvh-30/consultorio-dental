<?php

namespace App\Support;

use App\Models\Cita;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ConsultaAgenda
{
    public const VISTAS = ['dayGridMonth', 'timeGridWeek', 'timeGridDay'];

    public static function contexto(array $entrada): array
    {
        $fecha = $entrada['agenda_fecha'] ?? null;
        $vista = $entrada['agenda_vista'] ?? null;
        $origen = $entrada['agenda_origen'] ?? null;
        $filtros = is_array($entrada['agenda_filtros'] ?? null) ? $entrada['agenda_filtros'] : [];

        return array_filter([
            'agenda_fecha' => self::fecha($fecha),
            'agenda_vista' => in_array($vista, self::VISTAS, true) ? $vista : null,
            'agenda_origen' => in_array($origen, ['lista', 'calendario', 'paciente'], true) ? $origen : null,
            'agenda_filtros' => array_filter([
                'q' => self::texto($filtros['q'] ?? null),
                'paciente' => self::texto($filtros['paciente'] ?? null),
                'estado' => in_array($filtros['estado'] ?? null, ['programada', 'atendida', 'cancelada'], true) ? $filtros['estado'] : null,
                'periodo' => in_array($filtros['periodo'] ?? null, ['hoy', 'semana'], true) ? $filtros['periodo'] : null,
                'fecha' => self::fecha($filtros['fecha'] ?? null),
            ], fn ($valor) => $valor !== null) ?: null,
        ], fn ($valor) => $valor !== null);
    }

    public static function fecha(mixed $valor): ?string
    {
        if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valor)) {
            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha && $fecha->format('Y-m-d') === $valor ? $valor : null;
    }

    public static function odontograma(Cita $cita, array $contexto = []): string
    {
        return route('pacientes.odontograma', [
            'paciente' => $cita->paciente_id,
            'cita' => $cita->id,
            ...self::contexto($contexto),
        ]);
    }

    public static function regreso(array $contexto, ?Cita $cita = null): string
    {
        $contexto = self::contexto($contexto);

        return match ($contexto['agenda_origen'] ?? null) {
            'lista' => route('citas.index', $contexto['agenda_filtros'] ?? []),
            'paciente' => $cita ? route('pacientes.show', $cita->paciente_id) : route('pacientes.index'),
            default => route('citas.calendario', [
                'fecha' => $contexto['agenda_fecha'] ?? $cita?->fecha_hora->toDateString(),
                'vista' => $contexto['agenda_vista'] ?? null,
            ]),
        };
    }

    public static function desdeOdontograma(Request $request, int $paciente): array
    {
        $referencia = $request->headers->get('referer') ?? $request->session()->previousUrl();
        if (parse_url($referencia ?? '', PHP_URL_PATH) !== route('pacientes.odontograma', $paciente, false)) {
            return [];
        }

        parse_str(parse_url($referencia, PHP_URL_QUERY) ?? '', $query);
        $cita = filter_var($query['cita'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $cita ? ['cita' => $cita, ...self::contexto($query)] : [];
    }

    public static function citaParaSeguimiento(Request $request, int $paciente, string $fecha): ?int
    {
        $contexto = self::desdeOdontograma($request, $paciente);
        if (!isset($contexto['cita'])) {
            return null;
        }

        return Cita::query()->whereKey($contexto['cita'])
            ->where('paciente_id', $paciente)
            ->whereIn('estado', ['programada', 'atendida'])
            ->whereDate('fecha_hora', Carbon::parse($fecha)->toDateString())
            ->value('id');
    }

    private static function texto(mixed $valor): ?string
    {
        return is_string($valor) && $valor !== '' && mb_strlen($valor) <= 255 ? $valor : null;
    }
}
