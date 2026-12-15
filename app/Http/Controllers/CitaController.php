<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Paciente;
use App\Support\ConsultaAgenda;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CitaController extends Controller
{
    /**
     * Listado de citas
     */
    public function index(Request $request)
    {
        $estados = [
            'programada' => 'Programadas',
            'atendida' => 'Atendidas',
            'cancelada' => 'Canceladas',
        ];
        $periodos = ['hoy' => 'Hoy', 'semana' => 'Esta semana'];
        $filtros = array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', Rule::in(array_keys($estados))],
            'periodo' => ['nullable', Rule::in(array_keys($periodos))],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'paciente' => ['nullable', 'string', 'max:255'],
        ]), fn ($valor) => $valor !== null && $valor !== '');

        $query = Cita::with('paciente')->withExists('evolucion');

        if (isset($filtros['q'])) {
            $termino = '%' . $filtros['q'] . '%';
            $query->where(fn ($coincidencias) => $coincidencias
                ->whereLike('motivo', $termino)
                ->orWhereHas('paciente', fn ($paciente) => $paciente->whereLike('nombre', $termino)));
        }

        if (isset($filtros['paciente'])) {
            $query->whereHas('paciente', fn ($paciente) => $paciente
                ->whereLike('nombre', '%' . $filtros['paciente'] . '%'));
        }

        if (isset($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        if (isset($filtros['fecha'])) {
            unset($filtros['periodo']);
            $inicio = CarbonImmutable::parse($filtros['fecha'])->startOfDay();
            $fin = $inicio->addDay();
        } elseif (isset($filtros['periodo'])) {
            $hoy = now()->toImmutable()->startOfDay();

            [$inicio, $fin] = match ($filtros['periodo']) {
                'hoy' => [$hoy, $hoy->addDay()],
                'semana' => [
                    $hoy->startOfWeek(CarbonImmutable::MONDAY),
                    $hoy->startOfWeek(CarbonImmutable::MONDAY)->addWeek(),
                ],
            };
        }

        if (isset($inicio, $fin)) {
            $query->where('fecha_hora', '>=', $inicio)
                ->where('fecha_hora', '<', $fin);
        }

        $citas = $query
            ->orderBy('fecha_hora', 'desc')
            ->get();

        $vista = view('citas.index', compact('citas', 'filtros', 'estados', 'periodos'));

        return $request->boolean('_listado') ? $vista->fragments() : $vista;
    }


    /**
     * Formulario de creación
     */
    public function create(Request $request, ?Paciente $paciente = null)
    {
        $pacientes = Paciente::orderBy('nombre')->get();
        $pacienteSeleccionado = $paciente?->id;
        $contextoAgenda = ConsultaAgenda::contexto($request->query());

        return view('citas.create', compact('pacientes', 'pacienteSeleccionado', 'contextoAgenda'));
    }

    /**
     * Guardar cita
     */
    public function store(Request $request)
    {
        $request->validate([
            'paciente_id' => 'required|exists:pacientes,id',
            'fecha_hora' => 'required|date',
            'motivo' => 'required|string|max:255',
        ]);

        $cita = Cita::create([
            'paciente_id' => $request->paciente_id,
            'fecha_hora' => $request->fecha_hora,
            'motivo' => $request->motivo,
            'observaciones' => $request->observaciones,
            'estado' => 'programada',
        ]);

        $contexto = ConsultaAgenda::contexto($request->all());

        return redirect($contexto ? ConsultaAgenda::regreso($contexto, $cita) : route('citas.index'))
            ->with('success', 'Cita registrada correctamente');
    }

    /**
     * Mostrar cita
     */
    public function show(Cita $cita)
    {
        $cita->load('paciente');
        if ($cita->estado === 'atendida') {
            $cita->load('evolucion.firma');
        }

        return view('citas.show', compact('cita'));
    }

    /**
     * Formulario de edición
     */
    public function edit(Cita $cita)
    {
        abort_unless($cita->estado === 'programada', 403);

        $pacientes = Paciente::orderBy('nombre')->get();
        return view('citas.edit', compact('cita', 'pacientes'));
    }

    /**
     * Actualizar cita
     */
    public function update(Request $request, Cita $cita)
    {
        abort_unless($cita->estado === 'programada', 403);

        $datos = $request->validate([
            'paciente_id' => 'required|exists:pacientes,id',
            'fecha_hora' => 'required|date',
            'motivo' => 'required|string|max:255',
            'estado' => 'required|in:programada,atendida,cancelada',
            'observaciones' => 'nullable|string',
        ]);

        DB::transaction(function () use ($cita, $datos) {
            $actual = Cita::query()->lockForUpdate()->findOrFail($cita->id);
            abort_unless($actual->estado === 'programada', 403);
            $actual->update($datos);
        });

        return redirect()->route('citas.index')
            ->with('success', 'Cita actualizada correctamente');
    }

    /**
     * Eliminar cita
     */
    public function destroy(Cita $cita)
    {
        $cita->delete();

        return redirect()->route('citas.index')
            ->with('success', 'Cita eliminada correctamente');
    }
    
    public function calendario(Request $request)
    {
        $fechaAgenda = ConsultaAgenda::fecha($request->query('fecha'));
        $vista = $request->query('vista');
        $vistaAgenda = in_array($vista, ConsultaAgenda::VISTAS, true) ? $vista : null;
        $estadoAgenda = $request->validate([
            'estado' => ['nullable', Rule::in(array_keys(Cita::ESTADOS))],
        ])['estado'] ?? null;

        $usuario = $request->user();
        $enlaceAgenda = $usuario->agenda_token ? route('citas.suscripcion.archivo', [
            'usuario' => $usuario->id,
            'token' => $usuario->agenda_token,
        ]) : null;

        $claveAgenda = $usuario->agenda_clave;
        $enlaceAgendaConDetalles = $claveAgenda
            ? route('citas.suscripcion.archivo.detalles', ['usuario' => $usuario->id])
            : null;

        return response()->view('citas.calendario', compact(
            'fechaAgenda', 'vistaAgenda', 'estadoAgenda', 'enlaceAgenda', 'claveAgenda', 'enlaceAgendaConDetalles',
        ))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function citasJson(Request $request)
    {
        $estado = $request->validate([
            'estado' => ['nullable', Rule::in(array_keys(Cita::ESTADOS))],
        ])['estado'] ?? null;
        $citas = Cita::with('paciente')->when($estado, fn ($query) => $query->where('estado', $estado))->get();

        return response()->json(
            $citas->map(function ($cita) {
                return [
                    'id' => $cita->id,
                    'title' => $cita->paciente->nombre,
                    'start' => $cita->fecha_hora,
                    'url' => route('citas.show', $cita->id),
                    'extendedProps' => [
                        'estado' => $cita->estado,
                        'motivo' => $cita->motivo,
                        'consulta' => ConsultaAgenda::odontograma($cita),
                    ],
                ];
            })
        );
    }

    public function atender(Request $request, Cita $cita)
    {
        if (!$cita->newQuery()->whereKey($cita->id)->where('estado', 'programada')->update(['estado' => 'atendida'])) {
            return back()->with('error', 'Solo se pueden atender citas programadas.');
        }

        $regreso = $request->boolean('desde_consulta')
            ? redirect(ConsultaAgenda::odontograma($cita, $request->all()))
            : back();

        return $regreso->with('success', 'La cita fue marcada como atendida.');
    }

    public function cancelar(Request $request, Cita $cita)
    {
        $destino = $request->boolean('desde_consulta')
            ? ConsultaAgenda::odontograma($cita, $request->all())
            : route('citas.index');

        $cancelada = Cita::query()->whereKey($cita->id)->where('estado', 'programada')
            ->update(['estado' => 'cancelada']);

        if (!$cancelada) {
            return redirect($destino)->with('error', 'Solo se pueden cancelar citas programadas.');
        }

        return redirect($destino)->with('success', 'Cita cancelada correctamente.');
    }
}
