<?php

use App\Models\GrupoPaciente;
use App\Models\Paciente;
use App\Models\User;

test('la suscripción de iPhone publica horarios sin datos clínicos y se puede desactivar', function () {
    $this->travelTo(now()->setDate(2026, 12, 14)->setTime(9, 0));
    $usuario = User::factory()->create();
    $paciente = Paciente::create(['nombre' => 'Paciente ficticio']);
    $cita = $paciente->citas()->create([
        'fecha_hora' => '2026-12-15 10:30:00',
        'motivo' => 'Motivo privado',
        'estado' => 'programada',
        'observaciones' => 'Información reservada',
    ]);
    $paciente->citas()->create([
        'fecha_hora' => '2026-12-16 12:00:00', 'motivo' => 'Cita cancelada', 'estado' => 'cancelada',
    ]);

    $this->post(route('citas.suscripcion.activar'))->assertRedirect(route('login'));
    $this->actingAs($usuario)->post(route('citas.suscripcion.activar'))->assertRedirect(route('citas.calendario'));
    $link = route('citas.suscripcion.archivo', ['usuario' => $usuario->id, 'token' => $usuario->agenda_token]);
    expect($usuario->getRawOriginal('agenda_token'))->not->toBe($usuario->agenda_token);
    $this->get(route('citas.calendario'))->assertOk()->assertSee($link);
    auth()->forgetGuards();

    $respuesta = $this->get($link)->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertCookieMissing(config('session.cookie'))
        ->assertSee("BEGIN:VCALENDAR\r\n", false)
        ->assertSee('DTSTART:20261215T163000Z')
        ->assertDontSee('Paciente ficticio')
        ->assertDontSee('Motivo privado')
        ->assertDontSee('Información reservada')
        ->assertDontSee('20261216T180000Z');
    preg_match('/UID:([^\r\n]+)/', $respuesta->getContent(), $evento);

    $cita->update(['fecha_hora' => '2026-12-15 11:00:00']);
    $this->get($link)->assertOk()->assertSee('UID:'.$evento[1])->assertSee('DTSTART:20261215T170000Z');
    $cita->update(['estado' => 'cancelada']);
    $this->get($link)->assertOk()->assertDontSee('BEGIN:VEVENT');

    $this->actingAs($usuario)->delete(route('citas.suscripcion.revocar'))->assertRedirect(route('citas.calendario'));
    $this->get($link)->assertNotFound();
});

test('el nombre y el motivo solo se publican con la contraseña de la suscripción', function () {
    $this->travelTo(now()->setDate(2026, 12, 14)->setTime(9, 0));
    $usuario = User::factory()->create();
    $grupo = GrupoPaciente::create(['nombre' => 'Toluca']);
    $paciente = Paciente::create(['nombre' => 'Ángela, prueba', 'grupo_paciente_id' => $grupo->id]);
    $link = route('citas.suscripcion.archivo.detalles', ['usuario' => $usuario->id]);

    $this->post(route('citas.suscripcion.detalles.activar'))->assertRedirect(route('login'));
    $this->actingAs($usuario)->from(route('citas.calendario'))
        ->post(route('citas.suscripcion.detalles.activar'), ['clave_suscripcion' => 'demasiado-corta'])
        ->assertSessionHasErrors('clave_suscripcion')
        ->assertSessionMissing('_old_input.clave_suscripcion');
    $this->post(route('citas.suscripcion.detalles.activar'), ['clave_suscripcion' => 'frase de prueba para agenda'])
        ->assertRedirect(route('citas.calendario'));
    $clave = $usuario->agenda_clave;
    expect($clave)->toBe('frase de prueba para agenda');
    expect($usuario->getRawOriginal('agenda_clave'))->not->toBe($clave);
    $this->post(route('citas.suscripcion.detalles.activar'))->assertRedirect(route('citas.calendario'));
    expect($usuario->refresh()->agenda_clave)->toBe($clave);
    $this->get(route('citas.calendario'))->assertOk()->assertSee($link)->assertSee($clave);
    auth()->forgetGuards();

    $this->get($link)->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Basic realm="Agenda del consultorio"');
    $this->get($link, ['Authorization' => 'Basic '.base64_encode('agenda:incorrecta')])->assertUnauthorized();
    $credenciales = ['Authorization' => 'Basic '.base64_encode('agenda:'.$clave)];
    $this->get($link, $credenciales)->assertOk()->assertDontSee('BEGIN:VEVENT');

    $motivo = "Revisión; evaluación\r\n".str_repeat('ortodóncica ', 8);
    $cita = $paciente->citas()->create([
        'fecha_hora' => '2026-12-15 10:30:00',
        'motivo' => $motivo,
        'estado' => 'programada',
        'observaciones' => 'Nota clínica que no se comparte',
    ]);
    $contenido = $this->get($link, $credenciales)->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertCookieMissing(config('session.cookie'))
        ->assertSee('DTSTART:20261215T163000Z')
        ->assertDontSee('Nota clínica que no se comparte')->getContent();
    $textoIcs = str_replace("\r\n ", '', $contenido);
    expect($textoIcs)->toContain('SUMMARY:Ángela\\, prueba — Toluca — Programada')
        ->toContain('DESCRIPTION:Revisión\\; evaluación\\n'.str_repeat('ortodóncica ', 8));
    foreach (explode("\r\n", $contenido) as $linea) {
        expect(mb_check_encoding($linea, 'UTF-8'))->toBeTrue();
        expect(strlen($linea))->toBeLessThanOrEqual(75);
    }
    preg_match('/UID:([^\r\n]+)/', $contenido, $evento);

    $this->put($link, ['estado' => 'cancelada'], $credenciales)->assertStatus(405);
    expect($cita->refresh()->estado)->toBe('programada');
    $cita->update(['fecha_hora' => '2026-12-15 11:00:00']);
    $this->get($link, $credenciales)->assertOk()->assertSee('UID:'.$evento[1])->assertSee('DTSTART:20261215T170000Z');
    $cita->update(['estado' => 'cancelada']);
    $this->get($link, $credenciales)->assertOk()
        ->assertSee('UID:'.$evento[1])
        ->assertSee('SUMMARY:Ángela\\, prueba — Toluca — Cancelada')
        ->assertSee('TRANSP:TRANSPARENT');
    $paciente->update(['grupo_paciente_id' => null]);
    $cita->update(['estado' => 'atendida']);
    $this->travelTo(now()->addDays(2));
    $this->get($link, $credenciales)->assertOk()
        ->assertSee('UID:'.$evento[1])
        ->assertSee('SUMMARY:Ángela\\, prueba — Sin grupo — Atendida')
        ->assertDontSee('STATUS:CANCELLED');

    $this->actingAs($usuario)->delete(route('citas.suscripcion.detalles.revocar'))->assertRedirect(route('citas.calendario'));
    $this->get($link, $credenciales)->assertUnauthorized();
});
