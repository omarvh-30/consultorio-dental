<form class="record-form" action="{{ route('guardas.seguimiento', $guarda) }}" method="POST" data-guarda-formulario
      data-saldo="{{ $guarda->saldo() }}">
    @csrf
    <input type="hidden" name="firma">
    <input type="hidden" name="operacion" value="{{ ($seleccionado && $errors->any() ? old('operacion') : null) ?: (string) str()->uuid() }}">

    <div data-guarda-campos>
        <div class="mb-3">
            <label for="guarda-paso-{{ $guarda->id }}" class="form-label">Proceso</label>
            <select id="guarda-paso-{{ $guarda->id }}" name="tipo" class="form-select" required>
                @foreach ($acciones as $tipo => $etiqueta)
                    <option value="{{ $tipo }}" @selected($seleccionado && old('tipo') === $tipo)>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="guarda-fecha-{{ $guarda->id }}" class="form-label">Fecha del proceso</label>
            <input id="guarda-fecha-{{ $guarda->id }}" name="fecha" class="form-control" type="date"
                   min="{{ $guarda->fecha_inicio->toDateString() }}" max="{{ today()->toDateString() }}"
                   value="{{ $seleccionado ? old('fecha', today()->toDateString()) : today()->toDateString() }}" required>
        </div>
        <div class="mb-3">
            <label for="guarda-notas-{{ $guarda->id }}" class="form-label">Observaciones</label>
            <textarea id="guarda-notas-{{ $guarda->id }}" name="observaciones" class="form-control"
                      maxlength="4000" rows="2">{{ $seleccionado ? old('observaciones') : '' }}</textarea>
        </div>
        <div>
            <label for="guarda-importe-{{ $guarda->id }}" class="form-label">Importe</label>
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input id="guarda-importe-{{ $guarda->id }}" name="importe" class="form-control" type="number"
                       min="0" max="99999999.99" step=".01" inputmode="decimal"
                       value="{{ $seleccionado ? old('importe', '0.00') : '0.00' }}" required>
            </div>
        </div>

        @unless ($guarda->entregadoYLiquidado())
            <p class="small text-muted mt-3 mb-0">Las revisiones se habilitan al entregar y liquidar el aparato.</p>
        @endunless
        <div class="record-form__actions">
            <button type="submit" class="btn btn-primary">Continuar</button>
        </div>
    </div>

    <div class="d-none" data-guarda-resumen>
        <p class="fw-semibold mb-1" data-guarda-paso></p>
        <p class="mb-1" data-guarda-fecha></p>
        <p class="mb-1" data-guarda-importe></p>
        <p class="record-notes mb-2" data-guarda-notas></p>
        <p class="mb-2">Confirmo el proceso y el importe registrado.</p>
        <canvas class="signature-pad signature-pad--compact border rounded bg-white" aria-label="Firma del paciente"></canvas>
        <p class="alert alert-danger d-none mt-2 mb-0" role="alert" data-guarda-error></p>
        <button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-guarda-limpiar disabled>Limpiar firma</button>
        <div class="record-form__actions">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary" data-guarda-confirmar disabled>Confirmar y guardar</button>
        </div>
    </div>
</form>
