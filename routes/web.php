<?php
use App\Http\Controllers\AgendaSuscripcionController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\GrupoPacienteController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\EvolucionClinicaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PacientePdfController;
use App\Http\Controllers\ResumenClinicoController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\OrtodonciaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuardaController;
use App\Http\Controllers\ImagenClinicaController;
use App\Http\Controllers\ProtesisController;
use App\Http\Controllers\LimpiezaController;
use App\Http\Controllers\LimpiezaSeguimientoController;

Route::get('/', function () {
    return redirect()->route('login');
});


Route::middleware('auth')->group(function () {
    Route::get('/sesion/estado', function (\Illuminate\Http\Request $request) {
        return response()->json([
            'usuario' => $request->user()->getKey(),
            'csrf' => $request->session()->token(),
        ])->header('Cache-Control', 'private, no-store');
    })->name('sesion.estado');

    // Perfil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    // Recursos principales
    Route::resource('pacientes/grupos', GrupoPacienteController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->parameters(['grupos' => 'grupoPaciente'])
        ->names('pacientes.grupos');
    Route::resource('pacientes', PacienteController::class);
    Route::resource('citas', CitaController::class);

    // Evolución clínica
    Route::get('citas/{cita}/evolucion', [EvolucionClinicaController::class, 'create'])
        ->name('evolucion.create');

    Route::post('citas/{cita}/evolucion', [EvolucionClinicaController::class, 'store'])
        ->name('evolucion.store');

    Route::patch('citas/{cita}/atender',[CitaController::class, 'atender'])
        ->name('citas.atender');
    
    Route::patch('citas/{cita}/cancelar', [CitaController::class, 'cancelar'])
    ->name('citas.cancelar');


    // Historial
    Route::get('pacientes/{paciente}/historial', [PacienteController::class, 'historial'])
        ->name('pacientes.historial');

    Route::get('resumenes-clinicos', [ResumenClinicoController::class, 'general'])->name('resumenes-clinicos.index');
    Route::get('resumenes-clinicos/nuevo', [ResumenClinicoController::class, 'seleccionar'])->name('resumenes-clinicos.seleccionar');

    Route::prefix('pacientes/{paciente}/resumenes')->name('pacientes.resumenes.')->group(function () {
        Route::get('/', [ResumenClinicoController::class, 'index'])->name('index');
        Route::get('/nuevo', [ResumenClinicoController::class, 'create'])->name('create');
        Route::post('/', [ResumenClinicoController::class, 'store'])->name('store');
        Route::post('/vista-previa', [ResumenClinicoController::class, 'vistaPrevia'])->name('vista-previa');
        Route::get('/{resumen}/copiar', [ResumenClinicoController::class, 'copiar'])->whereNumber('resumen')->name('copiar');
        Route::get('/{resumen}/pdf', [ResumenClinicoController::class, 'pdf'])->whereNumber('resumen')->name('pdf');
    });

    // Calendario
    Route::get('calendario', [CitaController::class, 'calendario'])
        ->name('citas.calendario');

    Route::get('citas-json', [CitaController::class, 'citasJson'])
        ->name('citas.json');

    Route::post('calendario/suscripcion', [AgendaSuscripcionController::class, 'activar'])
        ->name('citas.suscripcion.activar');
    Route::delete('calendario/suscripcion', [AgendaSuscripcionController::class, 'revocar'])
        ->name('citas.suscripcion.revocar');
    Route::post('calendario/suscripcion/detalles', [AgendaSuscripcionController::class, 'activarDetalles'])
        ->name('citas.suscripcion.detalles.activar');
    Route::delete('calendario/suscripcion/detalles', [AgendaSuscripcionController::class, 'revocarDetalles'])
        ->name('citas.suscripcion.detalles.revocar');

    // Odontograma
    Route::get('pacientes/{paciente}/odontograma', [PacienteController::class, 'odontograma'])
        ->name('pacientes.odontograma');

    Route::post('pacientes/{paciente}/imagenes', [ImagenClinicaController::class, 'store'])
        ->name('imagenes-clinicas.store');
    Route::get('pacientes/{paciente}/imagenes/{imagen}/{version}', [ImagenClinicaController::class, 'archivo'])
        ->whereIn('version', ['miniatura', 'vista', 'original'])
        ->name('imagenes-clinicas.archivo');

    
    Route::post('/plan-tratamiento/guardar',[PacienteController::class, 'guardarPlan'])
        ->name('plan.guardar');

    Route::post('/plan/pago', [PacienteController::class, 'registrarPago'])
    ->name('plan.pago');

    Route::post('/plan/item/terminar',[PlanController::class, 'terminar'])
    ->name('plan.item.terminar');

    Route::post('/plan/finalizar', [PlanController::class, 'finalizarPlan'])
    ->name('plan.finalizar');

    // Guardar evolución del diente
    Route::post('odontograma/guardar', [PacienteController::class, 'guardarOdontograma'])
        ->name('odontograma.guardar');

    Route::get('citas/{cita}/pdf', [PacientePdfController::class, 'cita'])->name('citas.pdf');

    // PDF
    Route::get('pacientes/{paciente}/odontograma/pdf',[PacientePdfController::class, 'odontograma'])
        ->name('pacientes.odontograma.pdf');
    
    Route::get('/pacientes/{paciente}/plan/pdf',[PacientePdfController::class, 'planTratamiento'])
        ->name('pacientes.plan.pdf');

    Route::get('/ortodoncia/{ortodoncia}/timeline-pdf',[PacientePdfController::class, 'timelinePdf'])
        ->name('ortodoncia.timeline.pdf');

    Route::post('/plan/aceptar',[PlanController::class, 'aceptar'])
        ->name('plan.aceptar');

    Route::get('pacientes/protesis/{protesis}/pdf',[PacientePdfController::class, 'protesisTimelinePdf'])
        ->name('protesis.timeline.pdf');

    Route::get('pacientes/limpieza/{limpieza}/pdf',[PacientePdfController::class, 'limpiezasTimelinePdf'])
        ->name('limpiezas.timeline.pdf');

    // Ortodoncia
    Route::post('/ortodoncia/guardar', [OrtodonciaController::class, 'store'])
        ->name('ortodoncia.guardar');

    Route::post('/ortodoncia/cita/guardar', [OrtodonciaController::class, 'guardarCita'])
        ->name('ortodoncia.cita.guardar');

    Route::post('/ortodoncia/{ortodoncia}/abonos', [OrtodonciaController::class, 'abonar'])
        ->name('ortodoncia.abonar');

    Route::get('/ortodoncia/marcar-paso', [OrtodonciaController::class, 'volverDesdePaso']);

    Route::post('/ortodoncia/marcar-paso', [OrtodonciaController::class, 'marcarPaso'])
        ->name('ortodoncia.marcarPaso');

    // Dashboar
    Route::get('/buscar-pacientes', function () {
        return \App\Models\Paciente::select('id', 'nombre')
            ->where('nombre', 'like', '%'.request('q').'%')
            ->limit(10)
            ->get();
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['auth'])
        ->name('dashboard');

    Route::get('/pacientes/{paciente}/expediente', [PacienteController::class, 'historial'])
        ->name('pacientes.expediente');

    Route::get('/citas/crear/{paciente}', [CitaController::class, 'create'])
        ->name('citas.create.paciente');

    // Protesis
    Route::post('/pacientes/{paciente}/protesis',[ProtesisController::class, 'store'])
        ->name('protesis.store');

    Route::patch('/protesis/{protesis}/costo', [ProtesisController::class, 'definirCosto'])
        ->name('protesis.costo');

    Route::post('/protesis/{protesis}/seguimiento',[ProtesisController::class, 'storeSeguimiento'])
        ->name('protesis.seguimiento.store');

    Route::patch('/protesis/seguimientos/{seguimiento}/firma', [ProtesisController::class, 'firmarSeguimiento'])
        ->name('protesis.seguimiento.firma');

    Route::post('/protesis/{protesis}/finalizar',[ProtesisController::class, 'finalizar'])
        ->name('protesis.finalizar');


    Route::post('/pacientes/{paciente}/guardas', [GuardaController::class, 'store'])->name('guardas.store');
    Route::get('/guardas/{guarda}', [GuardaController::class, 'show'])->name('guardas.show');
    Route::post('/guardas/{guarda}/seguimientos', [GuardaController::class, 'seguimiento'])->name('guardas.seguimiento');
    Route::patch('/guardas/{guarda}/finalizar', [GuardaController::class, 'finalizar'])->name('guardas.finalizar');
    Route::get('/guardas/{guarda}/pdf', [GuardaController::class, 'pdf'])->name('guardas.pdf');

    /* Limpiezas */
    // Crear expediente de limpieza
    Route::post('/pacientes/{paciente}/limpiezas',[LimpiezaController::class, 'store'])
        ->name('limpiezas.store');
    // Actualizar expediente de limpieza
    Route::put('/limpiezas/{limpieza}',[LimpiezaController::class, 'update'])
        ->name('limpiezas.update');
    // Finalizar expediente
    Route::post('/limpiezas/{limpieza}/finalizar',[LimpiezaController::class, 'finalizar'])
        ->name('limpiezas.finalizar');
    // Eliminar expediente completo
    Route::delete('/limpiezas/{limpieza}',[LimpiezaController::class, 'destroy'])
        ->name('limpiezas.destroy');
    // Crear seguimiento
    Route::post('/limpiezas/{limpieza}/seguimiento',[LimpiezaSeguimientoController::class, 'store'])
        ->name('limpiezas.seguimiento.store');
    // Editar seguimiento
    Route::put('/limpieza-seguimiento/{seguimiento}',[LimpiezaSeguimientoController::class, 'update'])
        ->name('limpiezas.seguimiento.update');
    // Eliminar seguimiento
    Route::delete('/limpieza-seguimiento/{seguimiento}',[LimpiezaSeguimientoController::class, 'destroy'])
        ->name('limpiezas.seguimiento.destroy');


});

require __DIR__.'/auth.php';
