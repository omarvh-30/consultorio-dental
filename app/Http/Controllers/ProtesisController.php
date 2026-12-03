<?php

namespace App\Http\Controllers;

use App\Models\Paciente;
use App\Models\Protesis;
use App\Models\ProtesisSeguimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProtesisController extends Controller
{
    private const REGLAS_IMPORTE = 'numeric|decimal:0,2|min:0|max:99999999.99';

    private const MENSAJES_FIRMA = [
        'firma.required' => 'La firma del paciente es obligatoria.',
        'firma.max' => 'La firma supera el tamaño permitido.',
    ];

    public function store(Request $request, Paciente $paciente)
    {
        $datos = $request->validateWithBag('protesisNueva', [
            'tipo' => 'required|in:superior,inferior,completa,parcial',
            'zona' => 'nullable|in:maxilar,mandibula,bimaxilar',
            'fecha_inicio' => 'required|date',
            'observaciones' => 'nullable|string',
            'costo_total' => 'required|'.self::REGLAS_IMPORTE,
        ], [
            'costo_total.required' => 'Indica el costo total del tratamiento.',
            'costo_total' => 'Ingresa un costo entre $0.00 y $99,999,999.99, con hasta dos decimales.',
        ]);

        return DB::transaction(function () use ($paciente, $datos) {
            $paciente = Paciente::whereKey($paciente->id)->lockForUpdate()->firstOrFail();

            if ($paciente->protesisActiva()->exists()) {
                return back()->with('error', 'El paciente ya tiene una prótesis activa.')->with('mostrar_protesis', true);
            }

            $paciente->protesis()->create($datos + ['estado' => 'en_proceso']);

            if (!$paciente->es_protesis) {
                $paciente->update(['es_protesis' => true]);
            }

            return back()->with('success', 'Prótesis registrada correctamente.')->with('mostrar_protesis', true);
        });
    }

    public function definirCosto(Request $request, Protesis $protesis)
    {
        $datos = $request->validateWithBag('protesisCosto', [
            'costo_total' => 'required|'.self::REGLAS_IMPORTE,
        ], [
            'costo_total.required' => 'Indica el costo total del tratamiento.',
            'costo_total' => 'Ingresa un costo entre $0.00 y $99,999,999.99, con hasta dos decimales.',
        ]);

        return DB::transaction(function () use ($protesis, $datos) {
            $protesis = Protesis::whereKey($protesis->id)->lockForUpdate()->firstOrFail();

            if ($protesis->estado !== 'en_proceso' || $protesis->costo_total !== null) {
                return back()->with('error', 'Solo se puede definir el costo de una prótesis activa que no tenga costo registrado.')
                    ->with('mostrar_protesis', true);
            }

            if ($protesis->totalPagado()->isGreaterThan($datos['costo_total'])) {
                return back()->withErrors([
                    'costo_total' => 'El costo total no puede ser menor que los pagos registrados.',
                ], 'protesisCosto')->withInput();
            }

            $protesis->update($datos);

            return back()->with('success', 'Costo del tratamiento registrado.')->with('mostrar_protesis', true);
        });
    }

    public function finalizar(Request $request, Protesis $protesis)
    {
        $datos = $request->validateWithBag('protesisFinalizacion', [
            'fecha_termino' => 'required|date|after_or_equal:'.$protesis->fecha_inicio->toDateString(),
            'observaciones' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($protesis, $datos) {
            $protesis = Protesis::whereKey($protesis->id)->lockForUpdate()->firstOrFail();

            if ($protesis->estado !== 'en_proceso') {
                return back()->with('error', 'Esta prótesis no está activa.')->with('mostrar_protesis', true);
            }

            if (!$protesis->saldoPendiente()?->isZero()) {
                return back()->with('error', 'Para finalizar, define el costo total y liquida el saldo del tratamiento.')
                    ->with('mostrar_protesis', true);
            }

            $protesis->update($datos + ['estado' => 'finalizada', 'observaciones' => null]);

            return back()->with('success', 'Prótesis finalizada correctamente.')->with('mostrar_protesis', true);
        });
    }

    /**
     * Guardar seguimiento clínico
     */
    public function storeSeguimiento(Request $request, Protesis $protesis)
    {
        $datos = $request->validateWithBag('protesisSeguimiento', [
            'fecha' => 'required|date',
            'tipo_evento' => ['required', Rule::in(array_keys(ProtesisSeguimiento::ETAPAS))],
            'descripcion' => 'nullable|string',
            'pago' => 'nullable|'.self::REGLAS_IMPORTE,
            'firma' => $this->reglasFirma(),
        ], self::MENSAJES_FIRMA + [
            'pago.numeric' => 'Ingresa un importe válido.',
            'pago.decimal' => 'El pago admite hasta dos decimales.',
            'pago.min' => 'El pago no puede ser negativo.',
            'pago.max' => 'El pago supera el importe permitido.',
        ]);

        $datos['pago'] ??= 0;
        return DB::transaction(function () use ($protesis, $datos, $request) {
            $protesis = Protesis::whereKey($protesis->id)->lockForUpdate()->firstOrFail();

            if ($protesis->estado !== 'en_proceso') {
                return back()->with('error', 'No se pueden agregar seguimientos a una prótesis cerrada.')
                    ->with('mostrar_protesis', true);
            }

            $saldo = $protesis->saldoPendiente();

            if ($datos['pago'] > 0 && (!$saldo || $saldo->isLessThan($datos['pago']))) {
                $mensaje = $saldo
                    ? 'El pago no puede superar el saldo pendiente.'
                    : 'Define el costo total antes de registrar un pago.';

                return back()->withErrors(['pago' => $mensaje], 'protesisSeguimiento')
                    ->withInput($request->except('firma'));
            }

            $seguimiento = $protesis->seguimientos()->create($datos);

            return back()
                ->with('success', 'Seguimiento registrado con la firma del paciente.')
                ->with('protesis_seguimiento_id', $seguimiento->id);
        });
    }

    public function firmarSeguimiento(Request $request, ProtesisSeguimiento $seguimiento)
    {
        $request->session()->flash('protesis_seguimiento_id', $seguimiento->id);

        $datos = $request->validateWithBag('protesisFirma', [
            'firma' => $this->reglasFirma(),
        ], self::MENSAJES_FIRMA);

        $firmado = ProtesisSeguimiento::whereKey($seguimiento->id)
            ->where('pago', '>', 0)
            ->whereNull('firma')
            ->update(['firma' => $datos['firma']]);

        if (!$firmado) {
            return back()->with('error', 'Solo se puede firmar un pago registrado que esté pendiente de firma.');
        }

        return back()->with('success', 'Firma del pago guardada.');
    }

    private function reglasFirma(): array
    {
        return ['bail', 'required', 'string', 'max:350000', function ($attribute, $value, $fail) {
            $prefijo = 'data:image/png;base64,';
            $imagen = str_starts_with($value, $prefijo)
                ? base64_decode(substr($value, strlen($prefijo)), true)
                : false;

            if (!$imagen || (@getimagesizefromstring($imagen)[2] ?? null) !== IMAGETYPE_PNG) {
                $fail('La firma debe ser una imagen PNG válida.');
            }
        }];
    }
}
