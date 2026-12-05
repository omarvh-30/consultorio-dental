@php($recuperarCita = $recuperarSeguimiento && old('formulario') === 'cita')

<form method="POST" action="{{ route('ortodoncia.cita.guardar') }}" class="border rounded p-3 mb-4" data-ortodoncia-cita>
    @csrf
    <input type="hidden" name="ortodoncia_id" value="{{ $tratamiento->id }}">
    <input type="hidden" name="formulario" value="cita">
    <input type="hidden" name="operacion" value="{{ $recuperarCita ? old('operacion', str()->uuid()) : str()->uuid() }}">
    <input type="hidden" name="firma">
    <h3 class="h6 fw-semibold mb-3">Paso 4 · Registrar revisión o cambio de arcos</h3>

    <div data-campos-cita>
        <div class="row g-3">
            <div class="col-sm-6">
                <label class="form-label" for="fecha-{{ $modalId }}">Fecha de la cita</label>
                <input type="date" name="fecha" id="fecha-{{ $modalId }}" class="form-control"
                       min="{{ $tratamiento->fecha_colocacion->toDateString() }}" max="{{ today()->toDateString() }}"
                       value="{{ $recuperarCita ? old('fecha', today()->toDateString()) : today()->toDateString() }}" required>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="pago-{{ $modalId }}">Cobro de la cita</label>
                <input type="number" name="pago" id="pago-{{ $modalId }}" class="form-control" min="0" max="99999999.99" step="0.01"
                       value="{{ $recuperarCita ? old('pago') : '' }}" required>
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="superior-{{ $modalId }}">Arco superior</label>
                <input type="text" name="arco_superior" id="superior-{{ $modalId }}" class="form-control" maxlength="10"
                       value="{{ $recuperarCita ? old('arco_superior') : '' }}">
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="inferior-{{ $modalId }}">Arco inferior</label>
                <input type="text" name="arco_inferior" id="inferior-{{ $modalId }}" class="form-control" maxlength="10"
                       value="{{ $recuperarCita ? old('arco_inferior') : '' }}">
            </div>
        </div>
        <p class="small text-muted mt-2 mb-0">Indica al menos un arco. El cobro se registra por separado del pago inicial.</p>
        <button type="submit" class="btn btn-primary btn-sm mt-3">Continuar</button>
    </div>

    <div data-firma-cita class="d-none">
        <p class="small fw-semibold mb-2" data-resumen-cita></p>
        <p class="small mb-2">Firma del paciente</p>
        <canvas class="signature-pad border rounded" aria-label="Firma del paciente"></canvas>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-limpiar-firma disabled>Limpiar firma</button>
            <button type="submit" class="btn btn-success btn-sm" data-confirmar-cita disabled>Confirmar y guardar</button>
        </div>
    </div>
    <p class="small text-danger mt-2 mb-0 d-none" role="alert" data-error-cita></p>
</form>
