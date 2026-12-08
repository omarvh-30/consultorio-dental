<?php

namespace App\Http\Controllers;

use App\Models\Ortodoncia;
use App\Models\Paciente;
use App\Rules\FirmaPng;
use App\Support\ConsultaAgenda;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrtodonciaController extends Controller
{
    private const IMPORTE = 'numeric|decimal:0,2|min:0|max:99999999.99';

    private const REQUISITOS = [
        'fecha_profilaxis' => 'diagnostico',
        'fecha_colocacion' => 'fecha_profilaxis',
        'fecha_cierre_arcos' => 'fecha_colocacion',
        'fecha_retiro' => 'fecha_cierre_arcos',
        'fecha_retenedores' => 'fecha_retiro',
        'fecha_fin' => 'fecha_retenedores',
    ];

    public function store(Request $request): RedirectResponse
    {
        $request->session()->flash('ortodoncia_modal', 'nueva-ortodoncia');
        $datos = $request->validateWithBag('ortodoncia', [
            'paciente_id' => 'required|exists:pacientes,id',
            'tipo_brackets' => ['required', Rule::in(array_keys(Ortodoncia::TIPOS_BRACKETS))],
            'fecha_inicio' => 'required|date',
            'diagnostico' => 'nullable|string|max:10000',
            'costo_inicial' => 'required|'.self::IMPORTE,
            'abono_inicial' => 'nullable|'.self::IMPORTE.'|lte:costo_inicial',
            'operacion' => 'required|uuid',
        ]);

        DB::transaction(function () use ($datos) {
            $paciente = Paciente::lockForUpdate()->findOrFail($datos['paciente_id']);
            if ($paciente->ortodoncias()->where('estado', '!=', 'finalizado')->exists()) {
                $this->rechazar('tratamiento', 'Finaliza la ortodoncia abierta antes de iniciar otra.');
            }

            $ortodoncia = $paciente->ortodoncias()->create($datos);
            if (BigDecimal::of($datos['abono_inicial'] ?? 0)->isPositive()) {
                $ortodoncia->abonos()->create([
                    'importe' => $datos['abono_inicial'],
                    'operacion' => $datos['operacion'],
                ]);
            }
            if (!$paciente->es_ortodoncia) {
                $paciente->update(['es_ortodoncia' => true]);
            }
        });

        return $this->expediente($request, $datos['paciente_id'], 'Tratamiento de ortodoncia iniciado.');
    }

    public function abonar(Request $request, Ortodoncia $ortodoncia): RedirectResponse
    {
        $this->abrirSeguimiento($request, $ortodoncia->id);
        $datos = $request->validateWithBag('ortodoncia', [
            'costo_inicial' => 'nullable|'.self::IMPORTE,
            'importe' => 'nullable|'.self::IMPORTE,
            'operacion' => 'required|uuid',
        ]);

        DB::transaction(function () use ($ortodoncia, $datos) {
            $tratamiento = Ortodoncia::lockForUpdate()->findOrFail($ortodoncia->id);
            if ($tratamiento->abonos()->where('operacion', $datos['operacion'])->exists()) {
                return;
            }

            $this->validarAbierta($tratamiento);
            $importe = BigDecimal::of($datos['importe'] ?? 0);
            if ($tratamiento->costo_inicial === null) {
                if (!isset($datos['costo_inicial'])) {
                    $this->rechazar('costo_inicial', 'Define el costo inicial del tratamiento.');
                }
                $tratamiento->costo_inicial = $datos['costo_inicial'];
            } elseif (!$importe->isPositive()) {
                $this->rechazar('importe', 'Registra un abono mayor que cero.');
            }

            if ($importe->isGreaterThan($tratamiento->saldoInicial())) {
                $this->rechazar('importe', 'El abono supera el saldo inicial pendiente.');
            }
            $tratamiento->save();

            if ($importe->isPositive()) {
                $tratamiento->abonos()->create([
                    'importe' => $datos['importe'],
                    'operacion' => $datos['operacion'],
                ]);
            }
        });

        return $this->expediente($request, $ortodoncia->paciente_id, 'Pago inicial actualizado.');
    }

    public function volverDesdePaso(Request $request): RedirectResponse
    {
        $aviso = 'Abre el seguimiento de ortodoncia para comprobar el paso y continuar.';
        foreach ([$request->headers->get('referer'), $request->session()->previousUrl()] as $url) {
            $ruta = parse_url($url ?? '', PHP_URL_PATH);
            if (is_string($ruta) && preg_match('#^/pacientes/([1-9][0-9]*)/odontograma$#D', $ruta, $coincidencia)) {
                return redirect()->route('pacientes.odontograma', [
                    'paciente' => $coincidencia[1], 'tab' => 'ortodoncia',
                ])->with('aviso_guardado', $aviso);
            }
        }

        return redirect()->route('pacientes.index')->with('aviso_guardado', $aviso);
    }

    public function marcarPaso(Request $request): RedirectResponse
    {
        if ($request->input('campo') !== 'fecha_fin') {
            $this->abrirSeguimiento($request, $request->input('ortodoncia_id'));
        }
        $datos = $request->validateWithBag('ortodoncia', [
            'ortodoncia_id' => 'required|integer|exists:ortodoncias,id',
            'campo' => ['required', Rule::in(['diagnostico', ...array_keys(self::REQUISITOS)])],
            'diagnostico' => 'required_if:campo,diagnostico|nullable|string|max:10000',
        ]);

        $campo = $datos['campo'];
        $ortodoncia = DB::transaction(function () use ($datos, $campo) {
            $tratamiento = Ortodoncia::lockForUpdate()->findOrFail($datos['ortodoncia_id']);
            $this->validarAbierta($tratamiento);

            if ($tratamiento->{$campo}) {
                return $tratamiento;
            }
            if ($campo !== 'diagnostico' && !$tratamiento->{self::REQUISITOS[$campo]}) {
                $this->rechazar('paso', $campo === 'fecha_retiro'
                    ? 'Finaliza la etapa de arcos antes de registrar el retiro.'
                    : 'Completa el paso clínico anterior para continuar.');
            }
            if ($campo === 'fecha_cierre_arcos' && (!$tratamiento->seguimientoActivo() || !$tratamiento->citas()->exists())) {
                $this->rechazar('paso', 'Registra al menos una cita de arcos antes de finalizar la etapa.');
            }
            if ($campo === 'fecha_fin' && !$tratamiento->saldoInicial()?->isZero()) {
                $this->rechazar('cierre', 'Liquida el pago inicial antes de finalizar el tratamiento.');
            }

            $tratamiento->{$campo} = $campo === 'diagnostico' ? $datos['diagnostico'] : today();
            if ($campo === 'fecha_fin') {
                $tratamiento->estado = 'finalizado';
            }
            $tratamiento->save();

            return $tratamiento;
        });

        $mensaje = match ($campo) {
            'fecha_fin' => 'Ortodoncia finalizada.',
            'fecha_cierre_arcos' => 'Etapa de arcos finalizada. Ya puedes registrar el retiro de brackets.',
            default => 'Paso clínico actualizado.',
        };
        $respuesta = $this->expediente($request, $ortodoncia->paciente_id, $mensaje);
        if ($campo !== 'fecha_fin') {
            $this->abrirSeguimiento($request, $ortodoncia->id);
        }

        if ($campo === 'fecha_colocacion' || $campo === 'fecha_cierre_arcos') {
            $request->session()->flash('ortodoncia_paso', $campo === 'fecha_colocacion' ? 'arcos' : 'retiro');
        }

        return $respuesta;
    }

    public function guardarCita(Request $request): RedirectResponse
    {
        $this->abrirSeguimiento($request, $request->input('ortodoncia_id'));
        $datos = $request->validateWithBag('ortodoncia', [
            'ortodoncia_id' => 'required|integer|exists:ortodoncias,id',
            'fecha' => 'required|date|before_or_equal:today',
            'arco_superior' => 'required_without:arco_inferior|nullable|string|max:10',
            'arco_inferior' => 'required_without:arco_superior|nullable|string|max:10',
            'pago' => 'required|'.self::IMPORTE,
            'firma' => ['required', 'string', 'max:500000', new FirmaPng],
            'operacion' => 'required|uuid',
        ]);

        $ortodoncia = DB::transaction(function () use ($datos, $request) {
            $tratamiento = Ortodoncia::lockForUpdate()->findOrFail($datos['ortodoncia_id']);
            if ($tratamiento->citas()->where('operacion', $datos['operacion'])->exists()) {
                return $tratamiento;
            }
            if (!$tratamiento->seguimientoActivo()) {
                $this->rechazar('cita', 'Registra las citas después de la colocación y antes de finalizar la etapa de arcos.');
            }
            if ($tratamiento->fecha_colocacion->isAfter($datos['fecha'])) {
                $this->rechazar('fecha', 'La cita debe ser el día de la colocación o posterior.');
            }

            $datos['cita_id'] = ConsultaAgenda::citaParaSeguimiento($request, $tratamiento->paciente_id, $datos['fecha']);
            $tratamiento->citas()->create($datos);

            return $tratamiento;
        });

        return $this->expediente($request, $ortodoncia->paciente_id, 'Cita de ortodoncia registrada.');
    }

    private function abrirSeguimiento(Request $request, mixed $id): void
    {
        if (is_numeric($id)) {
            $request->session()->flash('ortodoncia_modal', 'seguimiento-ortodoncia-'.(int) $id);
        }
    }

    private function validarAbierta(Ortodoncia $ortodoncia): void
    {
        if (!$ortodoncia->estaAbierta()) {
            $this->rechazar('tratamiento', 'El tratamiento ya está finalizado.');
        }
    }

    private function rechazar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje])->errorBag('ortodoncia');
    }

    private function expediente(Request $request, int $paciente, string $mensaje): RedirectResponse
    {
        $request->session()->forget('ortodoncia_modal');

        return redirect()->route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'ortodoncia', ...ConsultaAgenda::desdeOdontograma($request, $paciente)])
            ->with('success', $mensaje);
    }
}
