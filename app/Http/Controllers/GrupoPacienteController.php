<?php

namespace App\Http\Controllers;

use App\Models\GrupoPaciente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GrupoPacienteController extends Controller
{
    public function index(): View
    {
        $grupos = GrupoPaciente::orderBy('nombre')->get();

        return view('pacientes.grupos.index', compact('grupos'));
    }

    public function create(): View
    {
        return view('pacientes.grupos.form', ['grupoPaciente' => new GrupoPaciente]);
    }

    public function store(Request $request): RedirectResponse
    {
        GrupoPaciente::create($this->validarGrupo($request));

        return to_route('pacientes.grupos.index')->with('success', 'Grupo registrado correctamente');
    }

    public function edit(GrupoPaciente $grupoPaciente): View
    {
        return view('pacientes.grupos.form', compact('grupoPaciente'));
    }

    public function update(Request $request, GrupoPaciente $grupoPaciente): RedirectResponse
    {
        $grupoPaciente->update($this->validarGrupo($request, $grupoPaciente));

        return to_route('pacientes.grupos.index')->with('success', 'Grupo actualizado correctamente');
    }

    private function validarGrupo(Request $request, ?GrupoPaciente $grupoPaciente = null): array
    {
        $nombreUnico = Rule::unique('grupos_pacientes', 'nombre');
        if ($grupoPaciente) {
            $nombreUnico->ignore($grupoPaciente);
        }

        return $request->validate([
            'nombre' => ['required', 'string', 'max:100', $nombreUnico],
            'color' => ['sometimes', 'required', 'string', 'regex:'.GrupoPaciente::FORMATO_COLOR],
        ], [
            'nombre.unique' => 'Ya existe un grupo con ese nombre.',
            'color.regex' => 'Elige un color válido en el selector.',
        ]);
    }
}
