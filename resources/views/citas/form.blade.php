<section class="record-panel record-panel--wide" aria-labelledby="cita-form-datos">
    <h2 id="cita-form-datos"><i class="bi bi-calendar-check" aria-hidden="true"></i> Datos de la cita</h2>
    <div class="record-panel__body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="cita-paciente" class="form-label">Paciente (obligatorio)</label>
                <select id="cita-paciente" name="paciente_id" class="form-select" required>
                    <option value="">Seleccionar paciente</option>
                    @foreach ($pacientes as $paciente)
                        <option value="{{ $paciente->id }}"
                                @selected(old('paciente_id', $cita->paciente_id ?? $pacienteSeleccionado ?? '') == $paciente->id)>
                            {{ $paciente->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label for="cita-fecha" class="form-label">Fecha y hora (obligatoria)</label>
                <input id="cita-fecha" type="datetime-local" name="fecha_hora" class="form-control"
                       value="{{ old('fecha_hora', isset($cita) ? $cita->fecha_hora->format('Y-m-d\TH:i') : '') }}" required>
            </div>

            <div class="{{ isset($cita) ? 'col-md-8' : 'col-12' }}">
                <label for="cita-motivo" class="form-label">Motivo (obligatorio)</label>
                <input id="cita-motivo" type="text" name="motivo" class="form-control"
                       placeholder="Ej. Limpieza, dolor o revisión" maxlength="255"
                       value="{{ old('motivo', $cita->motivo ?? '') }}" required>
            </div>

            @isset($cita)
                <div class="col-md-4">
                    <label for="cita-estado" class="form-label">Estado</label>
                    <select id="cita-estado" name="estado" class="form-select" required>
                        <option value="programada" @selected(old('estado', $cita->estado) === 'programada')>Programada</option>
                        <option value="atendida" @selected(old('estado', $cita->estado) === 'atendida')>Atendida</option>
                        <option value="cancelada" @selected(old('estado', $cita->estado) === 'cancelada')>Cancelada</option>
                    </select>
                </div>
            @endisset

            <div class="col-12">
                <label for="cita-observaciones" class="form-label">Observaciones</label>
                <textarea id="cita-observaciones" name="observaciones" class="form-control" rows="3">{{ old('observaciones', $cita->observaciones ?? '') }}</textarea>
            </div>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        if (window.jQuery?.fn.select2) {
            window.jQuery('#cita-paciente').select2({
                placeholder: 'Buscar paciente…',
                allowClear: true,
                width: '100%',
            });
        }
    </script>
@endpush
