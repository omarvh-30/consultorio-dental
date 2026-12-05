<div class="row g-3">
    <div class="col-md-6">
        <label for="evolucion-diagnostico" class="form-label">Diagnóstico (obligatorio)</label>
        <textarea id="evolucion-diagnostico" name="diagnostico" class="form-control" rows="3"
                  required>{{ old('diagnostico') }}</textarea>
    </div>

    <div class="col-md-6">
        <label for="evolucion-procedimiento" class="form-label">Procedimiento (obligatorio)</label>
        <textarea id="evolucion-procedimiento" name="procedimiento" class="form-control" rows="3"
                  required>{{ old('procedimiento') }}</textarea>
    </div>

    <div class="col-12">
        <label for="evolucion-indicaciones" class="form-label">Indicaciones</label>
        <textarea id="evolucion-indicaciones" name="indicaciones" class="form-control" rows="2">{{ old('indicaciones') }}</textarea>
    </div>
</div>
