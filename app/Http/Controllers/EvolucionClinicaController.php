<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Rules\FirmaPng;
use App\Support\ConsultaAgenda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EvolucionClinicaController extends Controller
{
    public function create(Cita $cita)
    {
        if ($cita->evolucion) {
            return redirect()->route('citas.show', $cita);
        }

        if ($cita->estado === 'programada') {
            return redirect(ConsultaAgenda::odontograma($cita).'#consulta-nota');
        }

        if ($cita->estado !== 'atendida') {
            return redirect()->route('citas.show', $cita);
        }

        return view('evolucion.create', compact('cita'));
    }

    public function store(Request $request, Cita $cita)
    {
        $desdeConsulta = $request->boolean('desde_consulta');
        if ($desdeConsulta) {
            $request->session()->flash('consulta_nota', $cita->id);
        }

        $datos = $request->validate([
            'diagnostico' => 'required|string',
            'procedimiento' => 'required|string',
            'indicaciones' => 'nullable|string',
            'firma_base64' => ['required', 'string', 'max:350000', new FirmaPng],
        ], ['firma_base64.required' => 'La firma del paciente es obligatoria.']);

        DB::transaction(function () use ($cita, $datos) {
            $cita = Cita::lockForUpdate()->findOrFail($cita->id);
            if (!in_array($cita->estado, ['programada', 'atendida'], true)) {
                throw ValidationException::withMessages(['diagnostico' => 'La cita cancelada no admite una nota clínica.']);
            }

            if ($cita->evolucion()->exists()) {
                throw ValidationException::withMessages(['diagnostico' => 'Esta cita ya tiene una nota clínica.']);
            }

            $evolucion = $cita->evolucion()->create(collect($datos)->except('firma_base64')->all());
            $evolucion->firma()->create(['firma_base64' => $datos['firma_base64']]);
        });

        $request->session()->forget('consulta_nota');
        $destino = $desdeConsulta
            ? ConsultaAgenda::odontograma($cita, $request->all())
            : route('citas.show', $cita);

        return redirect($destino)->with('success', 'Nota clínica registrada con la firma del paciente.');
    }
}
