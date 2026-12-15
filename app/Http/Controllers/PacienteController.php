<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\GrupoPaciente;
use App\Models\Paciente;
use App\Models\ImagenClinica;
use App\Support\ArchivosClinicos;
use Illuminate\Http\Request;
use App\Models\Odontograma;
use App\Models\HistoriaOdontologica;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Support\PdfClinico;
use App\Models\TreatmentCatalog;
use App\Models\TreatmentPlan;
use App\Models\TreatmentPlanItem;
use App\Models\TreatmentPayment;
use App\Support\ConsultaAgenda;


class PacienteController extends Controller
{
    /**
     * Mostrar listado de pacientes
     */
    public function index(Request $request)
    {
        $grupos = GrupoPaciente::orderBy('nombre')->get();
        $tipos = [
            'general' => 'Consulta general',
            'ortodoncia' => 'Ortodoncia',
            'protesis' => 'Prótesis',
            'guardas' => 'Aparatos ortopédicos',
        ];
        $filtros = array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'tipo' => ['nullable', Rule::in(array_keys($tipos))],
            'grupo' => ['nullable', Rule::in([...$grupos->modelKeys(), 'sin-grupo'])],
            'nombre' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
        ]), fn ($valor) => $valor !== null && $valor !== '');

        $query = Paciente::with('grupo');

        if (($filtros['grupo'] ?? null) === 'sin-grupo') {
            $query->whereNull('grupo_paciente_id');
        } elseif (isset($filtros['grupo'])) {
            $query->where('grupo_paciente_id', $filtros['grupo']);
        }

        if (isset($filtros['q'])) {
            $termino = '%' . $filtros['q'] . '%';
            $query->where(fn ($coincidencias) => $coincidencias
                ->whereLike('nombre', $termino)
                ->orWhereLike('telefono', $termino)
                ->orWhereLike('email', $termino));
        }

        foreach (['nombre', 'telefono', 'email'] as $campo) {
            if (isset($filtros[$campo])) {
                $query->whereLike($campo, '%' . $filtros[$campo] . '%');
            }
        }

        match ($filtros['tipo'] ?? null) {
            'general' => $query->where('es_ortodoncia', false)->where('es_protesis', false)->where('es_guardas', false),
            'ortodoncia' => $query->where('es_ortodoncia', true),
            'protesis' => $query->where('es_protesis', true),
            'guardas' => $query->where('es_guardas', true),
            default => null,
        };

        $pacientes = $query->orderBy('nombre')->orderBy('id')->get();

        $vista = view('pacientes.index', compact('pacientes', 'filtros', 'tipos', 'grupos'));

        return $request->boolean('_listado') ? $vista->fragments() : $vista;
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        $grupos = GrupoPaciente::orderBy('nombre')->get();

        return view('pacientes.create', compact('grupos'));
    }

    /**
     * Guardar paciente
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'grupo_paciente_id' => 'nullable|integer|exists:grupos_pacientes,id',
        'es_guardas' => 'sometimes|boolean',
            'telefono' => 'nullable|string|max:50',
            'email' => 'nullable|email',
            'fecha_nacimiento' => 'nullable|date',
            'sexo' => 'nullable|in:M,F',

            'antecedentes_heredofamiliares' => 'nullable|string',
            'antecedentes_patologicos' => 'nullable|string',
            'antecedentes_no_patologicos' => 'nullable|string',

            'tratamiento_medico' => 'nullable|string',

            'enfermedades' => 'nullable|string',
            'traumatismos' => 'nullable|string',
            'transfusiones_cirugias' => 'nullable|string',

            'tipo_sangre' => 'nullable|string|max:10',

            'contacto_emergencia' => 'nullable|string|max:255',
            'telefono_emergencia' => 'nullable|string|max:50',

            'motivo_consulta' => 'nullable|string',
    ]);


        Paciente::create($request->all());

        return redirect()->route('pacientes.index')
            ->with('success', 'Paciente registrado correctamente');
    }

    /**
     * Mostrar paciente
     */
    public function show(Paciente $paciente)
    {
        $citasHoy = $paciente->citas()->whereDate('fecha_hora', today())
            ->where('estado', 'programada')->orderBy('fecha_hora')->get();

        return view('pacientes.show', compact('paciente', 'citasHoy'));
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(Paciente $paciente)
    {
        $grupos = GrupoPaciente::orderBy('nombre')->get();

        return view('pacientes.edit', compact('paciente', 'grupos'));
    }

    /**
     * Actualizar paciente
     */
    public function update(Request $request, Paciente $paciente)
    {
        $request->validate([
        'nombre' => 'required|string|max:255',
        'grupo_paciente_id' => 'nullable|integer|exists:grupos_pacientes,id',
        'es_guardas' => 'sometimes|boolean',
        'telefono' => 'nullable|string|max:50',
        'email' => 'nullable|email',
        'fecha_nacimiento' => 'nullable|date',
        'sexo' => 'nullable|in:M,F',

        'antecedentes_heredofamiliares' => 'nullable|string',
        'antecedentes_patologicos' => 'nullable|string',
        'antecedentes_no_patologicos' => 'nullable|string',

        'tratamiento_medico' => 'nullable|string',

        'enfermedades' => 'nullable|string',
        'traumatismos' => 'nullable|string',
        'transfusiones_cirugias' => 'nullable|string',

        'tipo_sangre' => 'nullable|string|max:10',

        'contacto_emergencia' => 'nullable|string|max:255',
        'telefono_emergencia' => 'nullable|string|max:50',

        'motivo_consulta' => 'nullable|string',
        ]);

        $paciente->update($request->all());

        return redirect()->route('pacientes.index')
            ->with('success', 'Paciente actualizado correctamente');
    }

    /**
     * Eliminar paciente
     */
    public function destroy(Paciente $paciente)
    {
        $imagenes = DB::transaction(function () use ($paciente) {
            $paciente = Paciente::query()->lockForUpdate()->findOrFail($paciente->id);
            $imagenes = $paciente->imagenesClinicas()->get();
            $paciente->delete();

            return $imagenes;
        });

        foreach ($imagenes as $imagen) {
            try {
                ArchivosClinicos::borrar($imagen);
            } catch (\Throwable $error) {
                report($error);
            }
        }

        return redirect()->route('pacientes.index')
            ->with('success', 'Paciente eliminado correctamente');
    }

    /**
     * Mostrar historial clínico completo del paciente
     */
    public function historial(Paciente $paciente)
    {
        // Cargar citas + evolución
        $paciente->load([
            'citas' => function ($q) {
                $q->latest('fecha_hora')->latest('id')->withCount(array_keys(Cita::SEGUIMIENTOS));
            },
            'citas.evolucion'
        ]);

        return view('pacientes.historial', compact('paciente'));
    }
    /**
     * Mostrar odontograma
     */
public function odontograma(Request $request, Paciente $paciente)
{
    $contextoConsulta = ConsultaAgenda::contexto($request->query());
    $citaId = $request->query('cita');
    $citaConsulta = null;
    if ($citaId !== null) {
        abort_unless(is_string($citaId) && ctype_digit($citaId) && (int) $citaId > 0, 404);
        $citaConsulta = $paciente->citas()->with('evolucion.firma')
            ->withCount(array_keys(Cita::SEGUIMIENTOS))->findOrFail((int) $citaId);
    }

    $galeriaClinica = $request->query('tab') === 'imagenes';
    $datosGaleria = [];

    if ($galeriaClinica) {
        $tratamientosImagen = ImagenClinica::tratamientos($paciente);
        $tratamientoImagen = $request->query('tratamiento');
        $filtrosImagen = ImagenClinica::FILTROS + $tratamientosImagen;
        abort_unless($tratamientoImagen === null || (is_string($tratamientoImagen) && isset($filtrosImagen[$tratamientoImagen])), 404);

        $consultaImagenes = $paciente->imagenesClinicas()->with('vinculos');
        match ($tratamientoImagen) {
            'diente' => $consultaImagenes->whereNotNull('diente'),
            'radiografias' => $consultaImagenes->where('tipo', 'radiografia'),
            null => $consultaImagenes,
            default => $consultaImagenes->whereHas('vinculos', fn ($vinculos) => $vinculos->where('tratamiento', $tratamientoImagen)),
        };
        $imagenesVisibles = $consultaImagenes->latest('fecha')->latest('id')->get();

        $datosGaleria = compact('tratamientosImagen', 'filtrosImagen', 'tratamientoImagen', 'imagenesVisibles');
        if ($request->boolean('_galeria')) {
            return response()->view('pacientes.imagenes.index', $datosGaleria + compact('paciente', 'citaConsulta'))
                ->header('Cache-Control', 'private, no-store');
        }
    }

    $citasRecientes = $paciente->citas()->with('evolucion')->withCount(array_keys(Cita::SEGUIMIENTOS))
        ->latest('fecha_hora')->latest('id')->limit(5)->get();

    // ===== LO QUE YA TENÍAS =====
    $odontograma = $paciente->odontograma->keyBy('diente');

    // Historia odontológica
    $historiaOdonto = HistoriaOdontologica::where('paciente_id', $paciente->id)
        ->orderBy('created_at', 'desc')
        ->get();

    $superior = [
        18,17,16,15,14,13,12,11,
        21,22,23,24,25,26,27,28
    ];

    $inferior = [
        48,47,46,45,44,43,42,41,
        31,32,33,34,35,36,37,38
    ];


    // ===== 🟢 LO NUEVO DEL PLAN =====

    $dientesPlan = $paciente->odontograma
    ->where('requiere_tratamiento', true)
    ->pluck('estado','diente');

    $catalogo = TreatmentCatalog::all()
        ->groupBy('estado_asociado');
    // ===== 🟢 PLANES DEL PACIENTE =====

    // Todos los planes (histórico)
    $planes = TreatmentPlan::with(['items','pagos'])
        ->where('paciente_id', $paciente->id)
        ->orderByDesc('created_at')
        ->get();

    // Plan activo (NO finalizado)
    $planActivo = TreatmentPlan::where('paciente_id', $paciente->id)
    ->whereIn('estatus', ['borrador', 'aceptado', 'en_proceso'])
    ->latest()
    ->first();

    // ===== 🟢 LO QUE FALTABA (PARA WHATSAPP Y VISTA) =====

    $ultimaCita = $paciente->citas()
        ->whereNotIn('estado', ['cancelada','cancelado'])
        ->orderBy('fecha_hora','desc')
        ->first();

    $proximaCita = $paciente->citas()
        ->where('fecha_hora','>', now())
        ->orderBy('fecha_hora','asc')
        ->first();

    $planes = TreatmentPlan::with(['items', 'pagos'])
        ->where('paciente_id', $paciente->id)
        ->orderBy('created_at', 'desc')
        ->get();


    $paciente->load([
        'ortodoncias' => fn ($query) => $query->latest('id')->withSum('citas', 'pago'),
        'ortodoncias.abonos' => fn ($query) => $query->latest('id'),
        'ortodoncias.citas' => fn ($query) => $query->orderByRaw('COALESCE(fecha, created_at) DESC')->latest('id'),
        'guardas' => fn ($query) => $query->latest('fecha_inicio')->latest('id'),
        'guardas.seguimientos' => fn ($query) => $query->latest('fecha')->latest('id'),
    ]);

    // ===== RETORNO =====
    return view('pacientes.odontograma', compact(
        'paciente',
        'odontograma',
        'superior',
        'inferior',
        'historiaOdonto',
        'citaConsulta',
        'contextoConsulta',
        'citasRecientes',
        'galeriaClinica',
        'datosGaleria',

        'dientesPlan',
        'catalogo',

        // 🟢 NUEVOS
        'planes',
        'planActivo',

        'ultimaCita',
        'proximaCita'
    ));

}




public function guardarOdontograma(Request $request)
{
    $validator = Validator::make($request->all(), [
        'paciente_id' => 'required|exists:pacientes,id',
        'diente' => 'required|string',
        'estado' => 'required|string',
        'observaciones' => 'nullable|string',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    // Estado actual del diente
    Odontograma::updateOrCreate(
    [
        'paciente_id' => $request->paciente_id,
        'diente' => $request->diente,
    ],
    [
        'estado' => $request->estado,
        'requiere_tratamiento' => !in_array($request->estado, [
            'sano',
            'extraido'])
    ]
    );


    // Historia clínica (registro legal)
    HistoriaOdontologica::create([
        'paciente_id' => $request->paciente_id,
        'diente' => $request->diente,
        'estado' => $request->estado,
        'observaciones' => $request->observaciones,
        'fecha' => Carbon::now('America/Mexico_City')
    ]);

    return response()->json([
        'success' => true
    ]);
}

public function exportarPdf(Paciente $paciente)
{
    // Odontograma actual
    $odontograma = $paciente->odontograma->keyBy('diente');

    // Historia odontológica
    $historiaOdonto = HistoriaOdontologica::where('paciente_id', $paciente->id)
        ->orderBy('created_at', 'desc')
        ->get();

    // Última cita + evolución
    $ultimaCita = $paciente->citas()
        ->with(['evolucion.firma'])
        ->orderBy('fecha_hora', 'desc')
        ->first();


    $historiaOdonto = $historiaOdonto->map(function ($h) {
    $h->fecha = \Carbon\Carbon::parse($h->created_at)
        ->timezone('America/Mexico_City')
        ->format('d/m/Y H:i');
    return $h;
    });


    $svg = view('odontograma.svg', ['odontograma' => $odontograma, 'paciente' => $paciente, 'paraPdf' => true])->render();
    $pdf = PdfClinico::cargar('odontograma', [
        ...compact('paciente', 'odontograma', 'historiaOdonto', 'ultimaCita'),
        'odontogramaImg' => 'data:image/svg+xml;base64,'.base64_encode($svg),
    ]);

    return $pdf->download(
        'Expediente_Odontologico_' . $paciente->nombre . '.pdf'
    );
}

public function guardarPlan(Request $request)
{
    $request->validate([
        'paciente_id' => 'required|exists:pacientes,id',
        'items' => 'required|array'
    ]);

    // 🔒 VALIDAR QUE NO EXISTA PLAN ACTIVO
    $planActivo = TreatmentPlan::where('paciente_id', $request->paciente_id)
    ->whereIn('estatus', ['borrador', 'aceptado', 'en_proceso'])
    ->first();


    if ($planActivo) {
        return back()->with('error',
            'El paciente ya tiene un plan activo. Finalízalo antes de crear uno nuevo.'
        );
    }


    // ✅ 1. CREAR PLAN (AQUÍ NACE $plan)
    $plan = TreatmentPlan::create([
        'paciente_id' => $request->paciente_id,
        'total' => 0,
        'pagado' => 0,
        'saldo' => 0,
        'estatus' => 'borrador',
        'aceptado' => false
    ]);


    $total = 0;

    // ✅ 2. GUARDAR ITEMS
    foreach ($request->items as $diente => $item) {

        if (empty($item['tratamiento'])) {
            continue;
        }

        TreatmentPlanItem::create([
            'treatment_plan_id' => $plan->id,

            // 🟢 Tomamos el diente desde la KEY del array
            'diente' => $diente,

            'tratamiento' => $item['tratamiento'],

            'precio_catalogo' =>
                $item['precio_catalogo'] ?? $item['precio_paciente'],

            'precio_paciente' =>
                $item['precio_paciente'] ?? $item['precio_catalogo']
        ]);

        $total += (float) $item['precio_paciente'];
    }


    // ✅ 3. ACTUALIZAR TOTALES
    $plan->update([
        'total' => $total,
        'saldo' => $total
    ]);

    // ✅ 4. REDIRECCIÓN CORRECTA
    return redirect()
        ->route('pacientes.odontograma', [
            'paciente' => $request->paciente_id,
            ...ConsultaAgenda::desdeOdontograma($request, (int) $request->paciente_id),
        ])
        ->with('success', 'Plan creado correctamente');
}

public function registrarPago(Request $request)
{
    $data = $request->validate([
        'plan_id' => 'required|exists:treatment_plans,id',
        'monto'   => 'required|numeric|min:1',
        'metodo'  => 'nullable|string',
        'nota'    => 'nullable|string'
    ]);

    $plan = TreatmentPlan::findOrFail($data['plan_id']);

    // 🚫 NO permitir pagos si el plan no está aceptado
    if (!$plan->aceptado) {
        return back()->with('error', 'El plan aún no ha sido aceptado');
    }

    // 🚫 VALIDACIÓN CLAVE: no pagar más del saldo
    if ($data['monto'] > $plan->saldo) {
        return back()->with('error',
            'El monto excede el saldo pendiente ($' . number_format($plan->saldo, 2) . ')'
        );
    }

    // 1️⃣ Registrar pago
    TreatmentPayment::create([
        'treatment_plan_id' => $plan->id,
        'monto'  => $data['monto'],
        'metodo' => $data['metodo'],
        'nota'   => $data['nota']
    ]);

    // 2️⃣ Recalcular pagos
    $pagado = $plan->pagos()->sum('monto');
    $saldo  = $plan->total - $pagado;

    // 3️⃣ Actualizar solo montos (NO tocar estatus)
    $plan->update([
        'pagado' => $pagado,
        'saldo'  => $saldo
    ]);


    return back()->with('success', 'Pago registrado correctamente');
}




}
