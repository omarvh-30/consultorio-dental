@php($recuperarAlta = $modalOrtodoncia === 'nueva-ortodoncia')

<div class="modal fade" id="nueva-ortodoncia" tabindex="-1" aria-labelledby="titulo-nueva-ortodoncia">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <form class="modal-content record-form" method="POST" action="{{ route('ortodoncia.guardar') }}">
            @csrf
            <input type="hidden" name="paciente_id" value="{{ $paciente->id }}">
            <input type="hidden" name="operacion" value="{{ $recuperarAlta ? old('operacion', str()->uuid()) : str()->uuid() }}">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="titulo-nueva-ortodoncia">
                    {{ $paciente->ortodoncias->isEmpty() ? 'Nueva ortodoncia' : 'Nuevo retratamiento' }}
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @if ($recuperarAlta)
                    @include('pacientes.ortodoncia.errores')
                @endif
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="ortodoncia-brackets">Tipo de brackets</label>
                        <select name="tipo_brackets" id="ortodoncia-brackets" class="form-select" required>
                            <option value="">Selecciona un tipo</option>
                            @foreach (\App\Models\Ortodoncia::TIPOS_BRACKETS as $tipo => $etiqueta)
                                <option value="{{ $tipo }}" @selected($recuperarAlta && old('tipo_brackets') === $tipo)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="ortodoncia-inicio">Fecha de inicio</label>
                        <input type="date" name="fecha_inicio" id="ortodoncia-inicio" class="form-control"
                               value="{{ $recuperarAlta ? old('fecha_inicio', today()->toDateString()) : today()->toDateString() }}" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="ortodoncia-costo">Costo inicial de brackets</label>
                        <input type="number" name="costo_inicial" id="ortodoncia-costo" class="form-control" min="0" max="99999999.99" step="0.01"
                               value="{{ $recuperarAlta ? old('costo_inicial') : '' }}" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="ortodoncia-primer-abono">Abono inicial (opcional)</label>
                        <input type="number" name="abono_inicial" id="ortodoncia-primer-abono" class="form-control" min="0" max="99999999.99" step="0.01"
                               value="{{ $recuperarAlta ? old('abono_inicial') : '' }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="ortodoncia-diagnostico">Diagnóstico ortodóncico inicial (opcional)</label>
                        <textarea name="diagnostico" id="ortodoncia-diagnostico" class="form-control" rows="3" maxlength="10000">{{ $recuperarAlta ? old('diagnostico') : '' }}</textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Iniciar tratamiento</button>
            </div>
        </form>
    </div>
</div>
