<div id="modalNuevoGuarda" class="modal fade" tabindex="-1" aria-labelledby="modal-nuevo-guarda-titulo">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content record-form" method="POST" action="{{ route('guardas.store', $paciente) }}">
            @csrf
            <div class="modal-header bg-primary bg-opacity-10">
                <h2 id="modal-nuevo-guarda-titulo" class="modal-title fs-5">
                    <x-guarda-icon class="me-1" /> Nuevo aparato
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @if ($errors->nuevaGuarda->any())
                    <ul class="alert alert-danger" role="alert">
                        @foreach ($errors->nuevaGuarda->all() as $mensaje)
                            <li>{{ $mensaje }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="row g-3">
                    <div class="col-12">
                        <label for="tipo-aparato" class="form-label">Tipo de aparato</label>
                        <input type="text" name="nombre_aparato" id="tipo-aparato" class="form-control"
                               value="{{ old('nombre_aparato') }}" maxlength="100" placeholder="Ej. Hyrax" required>
                    </div>
                    <div class="col-md-4">
                        <label for="guarda-tipo" class="form-label">Arcada</label>
                        <select name="tipo" id="guarda-tipo" class="form-select">
                            <option value="">No aplica</option>
                            @foreach (\App\Models\Guarda::TIPOS as $tipo => $nombre)
                                <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="guarda-inicio" class="form-label">Fecha de inicio</label>
                        <input name="fecha_inicio" id="guarda-inicio" type="date" class="form-control"
                               value="{{ old('fecha_inicio', today()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="guarda-costo" class="form-label">Costo total del aparato</label>
                        <input name="costo_total" id="guarda-costo" type="number" min="0" max="99999999.99" step=".01"
                               class="form-control" value="{{ old('costo_total') }}" required>
                    </div>
                    <div class="col-12">
                        <label for="guarda-observaciones" class="form-label">Observaciones generales</label>
                        <textarea name="observaciones" id="guarda-observaciones" class="form-control"
                                  maxlength="4000" rows="2">{{ old('observaciones') }}</textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i> Crear aparato</button>
            </div>
        </form>
    </div>
</div>
