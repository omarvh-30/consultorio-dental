<?php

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
