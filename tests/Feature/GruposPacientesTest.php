<?php

use App\Models\GrupoPaciente;
use App\Models\Paciente;
use App\Models\User;

test('un grupo distingue pacientes homónimos y se puede cambiar o quitar', function () {
    $this->actingAs(User::factory()->create());
    $simi = GrupoPaciente::create(['nombre' => 'Simi']);
    $toluca = GrupoPaciente::create(['nombre' => 'Toluca']);
    $sinGrupo = Paciente::create(['nombre' => 'Paciente sin ficha de grupo']);

    $this->get(route('pacientes.create'))->assertOk()->assertSee('Sin grupo')->assertSee('Toluca');
    $this->post(route('pacientes.store'), ['nombre' => 'Ana García', 'grupo_paciente_id' => $toluca->id])
        ->assertRedirect(route('pacientes.index'));
    $paciente = Paciente::where('nombre', 'Ana García')->sole();
    $homonimo = Paciente::create(['nombre' => 'Ana García', 'grupo_paciente_id' => $simi->id]);

    $this->get(route('pacientes.index'))->assertOk()->assertSeeInOrder(['Ana García', 'Toluca', 'Ana García', 'Simi']);
    $this->get(route('pacientes.index', ['grupo' => $toluca->id, 'q' => 'Ana', '_listado' => 1]))
        ->assertOk()
        ->assertSee('Grupo: Toluca')
        ->assertSee(route('pacientes.show', $paciente))
        ->assertDontSee(route('pacientes.show', $homonimo));
    $this->get(route('pacientes.index', ['grupo' => 'sin-grupo', '_listado' => 1]))
        ->assertOk()
        ->assertSee(route('pacientes.show', $sinGrupo))
        ->assertDontSee(route('pacientes.show', $paciente));

    $this->get(route('pacientes.edit', $paciente))->assertOk()
        ->assertSee('value="'.$toluca->id.'" selected', false);
    $this->put(route('pacientes.update', $paciente), ['nombre' => $paciente->nombre, 'grupo_paciente_id' => $simi->id])
        ->assertRedirect(route('pacientes.index'));
    expect($paciente->fresh()->grupo->is($simi))->toBeTrue();
    $this->put(route('pacientes.update', $paciente), ['nombre' => $paciente->nombre, 'grupo_paciente_id' => ''])
        ->assertRedirect(route('pacientes.index'));
    expect($paciente->fresh()->grupo_paciente_id)->toBeNull();
    $this->postJson(route('pacientes.store'), ['nombre' => 'Grupo inválido', 'grupo_paciente_id' => 99999])
        ->assertUnprocessable()->assertJsonValidationErrors('grupo_paciente_id');
});

test('el catálogo acepta nuevos grupos y refleja un cambio de nombre en los pacientes asignados', function () {
    $this->get(route('pacientes.grupos.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create());
    $this->get(route('pacientes.grupos.create'))->assertOk()
        ->assertSeeText('Nombre del grupo')
        ->assertSeeText('Color de la etiqueta')
        ->assertSee('type="color"', false);
    $this->post(route('pacientes.grupos.store'), ['nombre' => 'CDMX', 'color' => '#793abc'])
        ->assertRedirect(route('pacientes.grupos.index'));
    $grupo = GrupoPaciente::where('nombre', 'CDMX')->sole();
    expect($grupo->color)->toBe('#793abc');
    Paciente::create(['nombre' => 'Paciente asignado', 'grupo_paciente_id' => $grupo->id]);

    $this->postJson(route('pacientes.grupos.store'), ['nombre' => 'CDMX'])
        ->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->postJson(route('pacientes.grupos.store'), ['nombre' => 'Otro grupo', 'color' => '#fff; color: red'])
        ->assertUnprocessable()->assertJsonValidationErrors('color');
    $this->get(route('pacientes.grupos.edit', $grupo))->assertOk()->assertSee('value="CDMX"', false);
    $this->put(route('pacientes.grupos.update', $grupo), ['nombre' => 'Ciudad de México', 'color' => '#137da8'])
        ->assertRedirect(route('pacientes.grupos.index'));
    $this->get(route('pacientes.index', ['grupo' => $grupo->id, '_listado' => 1]))
        ->assertOk()->assertSeeInOrder(['Grupo: Ciudad de México', 'Paciente asignado', 'Ciudad de México'])
        ->assertSee('--grupo-color: #137da8', false)
        ->assertDontSee('--grupo-color: #793abc', false);
});
