<?php

namespace App\Http\Controllers;

use App\Models\Guarda;
use App\Models\GuardaSeguimiento;
use App\Models\Paciente;
use App\Rules\FirmaPng;
use App\Support\ConsultaAgenda;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GuardaController extends Controller
{
    private const IMPORTE = 'numeric|decimal:0,2|min:0|max:99999999.99';

    public function store(Request $request, Paciente $paciente): RedirectResponse
    {
        $datos = $request->validateWithBag('nuevaGuarda', [
            'nombre_aparato' => ['required', 'string', 'max:100'],
            'tipo' => ['nullable', Rule::in(array_keys(Guarda::TIPOS))],
            'fecha_inicio' => 'required|date_format:Y-m-d',
            'costo_total' => 'required|'.self::IMPORTE,
            'observaciones' => 'nullable|string|max:4000',
        ], [], ['nombre_aparato' => 'tipo de aparato']);

        $guarda = DB::transaction(function () use ($paciente, $datos) {
            $paciente = Paciente::query()->lockForUpdate()->findOrFail($paciente->id);

            $anterior = $paciente->guardas()->whereNull('fecha_termino')->lockForUpdate()->first();
            if ($anterior) {
                if (!$anterior->entregadoYLiquidado()) {
                    throw ValidationException::withMessages([
                        'guarda_activo' => 'Entrega y liquida el aparato actual antes de registrar otro.',
                    ])->errorBag('nuevaGuarda');
                }

                $anterior->forceFill(['fecha_termino' => today()])->save();
            }

            $datos['tipo'] ??= Guarda::SIN_ARCADA;

            $paciente->forceFill(['es_guardas' => true])->save();

            return $paciente->guardas()->create($datos);
        });

        return $this->expediente($guarda)->with('success', 'Aparato registrado.');
    }

    public function show(Guarda $guarda): RedirectResponse
    {
        return $this->expediente($guarda)->with('guarda_seguimiento', $guarda->id);
    }

    private function expediente(Guarda $guarda): RedirectResponse
    {
        return redirect()->route('pacientes.odontograma', [
            'paciente' => $guarda->paciente_id,
            'tab' => 'guardas',
            ...ConsultaAgenda::desdeOdontograma(request(), $guarda->paciente_id),
        ]);
    }

    public function seguimiento(Request $request, Guarda $guarda): RedirectResponse
    {
        $request->session()->flash('guarda_seguimiento', $guarda->id);
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(GuardaSeguimiento::REGISTRABLES))],
            'fecha' => 'required|date_format:Y-m-d|before_or_equal:today',
            'operacion' => 'required|uuid',
            'observaciones' => 'nullable|string|max:4000',
            'importe' => 'required|'.self::IMPORTE,
            'firma' => ['bail', 'required', 'string', 'max:350000', new FirmaPng],
        ], ['firma.required' => 'La firma del paciente es obligatoria.']);

        DB::transaction(function () use ($guarda, $datos, $request) {
            $guarda = Guarda::query()->lockForUpdate()->findOrFail($guarda->id);
            if ($guarda->seguimientos()->where('operacion', $datos['operacion'])->exists()) {
                return;
            }

            $tipo = $datos['tipo'];

            if ($datos['fecha'] < $guarda->fecha_inicio->toDateString()) {
                throw ValidationException::withMessages(['fecha' => 'La fecha debe ser posterior o igual al inicio del aparato.']);
            }

            if ($tipo === 'revision') {
                if (! $guarda->entregadoYLiquidado()) {
                    throw ValidationException::withMessages(['tipo' => 'Registra la entrega y liquida el saldo para registrar una revisión.']);
                }

                $entrega = $guarda->seguimientos->firstWhere('tipo', 'entrega');
                if (! $entrega || $datos['fecha'] < $entrega->fecha->toDateString() || $datos['importe'] <= 0) {
                    throw ValidationException::withMessages(['importe' => 'Registra una revisión posterior a la entrega con un cobro mayor a cero.']);
                }

                $datos['fecha_programada'] = $guarda->proxima_revision?->toDateString();
                $guarda->forceFill(['proxima_revision' => null])->save();
            } else {
                if ($guarda->fecha_termino || ($tipo !== 'abono' && $tipo !== $guarda->siguienteEtapa())) {
                    throw ValidationException::withMessages(['tipo' => 'El paso no está disponible para este aparato.']);
                }

                if ($guarda->saldo()->isLessThan($datos['importe']) || ($tipo === 'abono' && $datos['importe'] <= 0)) {
                    throw ValidationException::withMessages(['importe' => 'El abono debe ser válido y no superar el saldo pendiente.']);
                }

                $etapaPrevia = $guarda->seguimientos->whereIn('tipo', [...array_keys(GuardaSeguimiento::ETAPAS), 'fabricacion'])->max('fecha');
                if ($tipo !== 'abono' && $etapaPrevia && $datos['fecha'] < $etapaPrevia->toDateString()) {
                    throw ValidationException::withMessages(['fecha' => 'La fecha no puede ser anterior a la etapa previa.']);
                }
            }

            $datos['cita_id'] = ConsultaAgenda::citaParaSeguimiento($request, $guarda->paciente_id, $datos['fecha']);
            $guarda->seguimientos()->create($datos);
        });

        $request->session()->forget('guarda_seguimiento');

        return $this->expediente($guarda)->with('success', 'Seguimiento registrado con la firma del paciente.');
    }

    public function finalizar(Guarda $guarda): RedirectResponse
    {
        DB::transaction(function () use ($guarda) {
            $guarda = Guarda::query()->lockForUpdate()->findOrFail($guarda->id);

            if (! $guarda->entregadoYLiquidado()) {
                throw ValidationException::withMessages(['cierre' => 'Para finalizar, registra la entrega y liquida el saldo del aparato.']);
            }

            if (! $guarda->fecha_termino) {
                $guarda->forceFill(['fecha_termino' => today()])->save();
            }
        });

        return $this->expediente($guarda)->with('success', 'Aparato finalizado.');
    }

    public function pdf(Request $request, Guarda $guarda)
    {
        $guarda->load(['paciente', 'seguimientos' => fn ($query) => $query->oldest('fecha')->oldest('id')]);

        $nombre = Str::slug($guarda->paciente->nombre) ?: $guarda->paciente_id;
        $archivo = "aparato-{$nombre}-{$guarda->id}.pdf";

        $pdf = Pdf::loadView('pacientes.pdf.guarda-timeline', ['guarda' => $guarda, 'fecha' => now()])
            ->setPaper('a4', 'portrait');

        return $request->boolean('view') ? $pdf->stream($archivo) : $pdf->download($archivo);
    }
}
