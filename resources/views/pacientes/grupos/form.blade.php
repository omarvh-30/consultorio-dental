@extends('layouts.app')

@section('content')
    <x-record-form :title="$grupoPaciente->exists ? 'Editar grupo' : 'Nuevo grupo'" icon="bi-people"
                   :back-url="route('pacientes.grupos.index')" back-label="Volver a Grupos"
                   :action="$grupoPaciente->exists ? route('pacientes.grupos.update', $grupoPaciente) : route('pacientes.grupos.store')"
                   :method="$grupoPaciente->exists ? 'PUT' : 'POST'" submit-label="Guardar grupo">
        <section class="record-panel">
            <div class="record-panel__body">
                <label for="grupo-nombre" class="form-label">Nombre del grupo</label>
                <input id="grupo-nombre" type="text" name="nombre" class="form-control"
                       value="{{ old('nombre', $grupoPaciente->nombre) }}" maxlength="100" required>

                @php
                    $color = old('color', $grupoPaciente->colorDeEtiqueta());
                    $color = is_string($color) && preg_match(\App\Models\GrupoPaciente::FORMATO_COLOR, $color)
                        ? strtolower($color)
                        : $grupoPaciente->colorDeEtiqueta();
                @endphp
                <div class="mt-3">
                    <label for="grupo-color" class="form-label">Color de la etiqueta</label>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <input id="grupo-color" type="color" name="color" class="form-control form-control-color"
                               value="{{ $color }}" required>
                        <span id="grupo-color-vista" class="record-pill grupo-paciente-etiqueta text-break"
                              style="--grupo-color: {{ $color }}">
                            <span class="grupo-paciente-muestra" aria-hidden="true"></span>
                            {{ $grupoPaciente->nombre ?? 'Vista previa' }}
                        </span>
                    </div>
                </div>
            </div>
        </section>
    </x-record-form>
@endsection

@push('scripts')
<script>
    const grupoColor = document.getElementById('grupo-color');
    const grupoVista = document.getElementById('grupo-color-vista');
    grupoColor.addEventListener('input', () => {
        grupoVista.style.setProperty('--grupo-color', grupoColor.value);
    });
</script>
@endpush
