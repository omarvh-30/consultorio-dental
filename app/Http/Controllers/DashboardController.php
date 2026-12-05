<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Limpieza;
use App\Models\Ortodoncia;
use App\Models\Paciente;
use App\Models\Protesis;

class DashboardController extends Controller
{
    public function index()
    {
        $ahora = now()->toImmutable();
        $hoy = $ahora->startOfDay();

        $citasHoy = Cita::with('paciente:id,nombre')
            ->withExists('evolucion')
            ->where('fecha_hora', '>=', $hoy)
            ->where('fecha_hora', '<', $hoy->addDay())
            ->orderBy('fecha_hora')
            ->orderBy('id')
            ->get();

        $citasPorEstado = $citasHoy->groupBy('estado');
        $citasPendientesHoy = $citasPorEstado->get('programada', collect());
        $alertasEvolucionPendiente = $citasPorEstado->get('atendida', collect())
            ->reject(fn (Cita $cita) => $cita->evolucion_exists);

        $proximaCita = Cita::with('paciente:id,nombre')
            ->where('estado', 'programada')
            ->where('fecha_hora', '>=', $ahora)
            ->orderBy('fecha_hora')
            ->orderBy('id')
            ->first();

        return view('dashboard', [
            'hoy' => $hoy,
            'citasHoy' => $citasHoy,
            'citasPorEstado' => $citasPorEstado,
            'citasPendientesHoy' => $citasPendientesHoy,
            'alertasEvolucionPendiente' => $alertasEvolucionPendiente,
            'proximaCita' => $proximaCita,
            'totalPacientes' => Paciente::count(),
            'ortodonciaActiva' => Ortodoncia::where('estado', 'activo')->count(),
            'protesisActiva' => Protesis::activa()->count(),
            'pacientesConGuarda' => Paciente::where('es_guardas', true)->count(),
            'limpiezasActivas' => Limpieza::where('estado', 'activa')->count(),
        ]);
    }
}
