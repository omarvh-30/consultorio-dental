<section class="record-panel" aria-labelledby="paciente-form-datos">
    <h2 id="paciente-form-datos"><i class="bi bi-person-vcard" aria-hidden="true"></i> Datos generales y contacto</h2>
    <div class="record-panel__body">
        <div class="row g-3">
            <div class="col-sm-7">
                <label for="paciente-nombre" class="form-label">Nombre completo (obligatorio)</label>
                <input id="paciente-nombre" type="text" name="nombre" class="form-control" maxlength="255"
                       value="{{ old('nombre', $paciente->nombre ?? '') }}" required>
            </div>

            <div class="col-sm-5">
                <label for="paciente-grupo" class="form-label">Grupo</label>
                <select id="paciente-grupo" name="grupo_paciente_id" class="form-select">
                    <option value="">Sin grupo</option>
                    @foreach ($grupos as $grupo)
                        <option value="{{ $grupo->id }}" @selected((string) old('grupo_paciente_id', $paciente->grupo_paciente_id ?? '') === (string) $grupo->id)>
                            {{ $grupo->nombre }}
                        </option>
                    @endforeach
                </select>
                @if ($grupos->isEmpty())
                    <p class="form-text mb-0">Crea el primer grupo desde Pacientes → Grupos.</p>
                @endif
            </div>

            <div class="col-sm-6">
                <label for="paciente-telefono" class="form-label">Teléfono</label>
                <input id="paciente-telefono" type="tel" name="telefono" class="form-control" maxlength="50"
                       value="{{ old('telefono', $paciente->telefono ?? '') }}">
            </div>

            <div class="col-sm-6">
                <label for="paciente-email" class="form-label">Correo electrónico</label>
                <input id="paciente-email" type="email" name="email" class="form-control"
                       placeholder="nombre@ejemplo.com" value="{{ old('email', $paciente->email ?? '') }}">
            </div>

            <div class="col-sm-6">
                <label for="paciente-fecha-nacimiento" class="form-label">Fecha de nacimiento</label>
                <input id="paciente-fecha-nacimiento" type="date" name="fecha_nacimiento" class="form-control"
                       value="{{ old('fecha_nacimiento', $paciente->fecha_nacimiento ?? '') }}">
            </div>

            <div class="col-sm-3">
                <label for="paciente-sexo" class="form-label">Sexo</label>
                <select id="paciente-sexo" name="sexo" class="form-select">
                    <option value="">Seleccionar</option>
                    <option value="M" @selected(old('sexo', $paciente->sexo ?? '') === 'M')>Masculino</option>
                    <option value="F" @selected(old('sexo', $paciente->sexo ?? '') === 'F')>Femenino</option>
                </select>
            </div>

            <div class="col-sm-3">
                <label for="paciente-tipo-sangre" class="form-label">Tipo de sangre</label>
                <select id="paciente-tipo-sangre" name="tipo_sangre" class="form-select">
                    <option value="">Seleccionar</option>
                    @foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $tipo)
                        <option value="{{ $tipo }}" @selected(old('tipo_sangre', $paciente->tipo_sangre ?? '') === $tipo)>
                            {{ $tipo }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</section>

<section class="record-panel" aria-labelledby="paciente-form-tipo">
    <h2 id="paciente-form-tipo"><i class="bi bi-tags" aria-hidden="true"></i> Tipo de paciente</h2>
    <div class="record-panel__body record-form__options">
        <div class="form-check form-switch mb-0">
            <input type="hidden" name="es_ortodoncia" value="0">
            <input id="es_ortodoncia" name="es_ortodoncia" type="checkbox" value="1" class="form-check-input"
                   @checked(old('es_ortodoncia', $paciente->es_ortodoncia ?? false))>
            <label for="es_ortodoncia" class="form-check-label">
                <x-ortodoncia-icon class="me-1 text-black bg-transparent border-0 p-0" /> Ortodoncia
            </label>
        </div>

        <div class="form-check form-switch mb-0">
            <input type="hidden" name="es_protesis" value="0">
            <input id="es_protesis" name="es_protesis" type="checkbox" value="1" class="form-check-input"
                   @checked(old('es_protesis', $paciente->es_protesis ?? false))>
            <label for="es_protesis" class="form-check-label">
                <i class="me-1 fa-solid fa-teeth-open" aria-hidden="true"></i> Prótesis
            </label>
        </div>

        <div class="form-check form-switch mb-0">
            <input type="hidden" name="es_guardas" value="0">
            <input id="es_guardas" name="es_guardas" type="checkbox" value="1" class="form-check-input"
                   @checked(old('es_guardas', $paciente->es_guardas ?? false))>
            <label for="es_guardas" class="form-check-label">
                <x-guarda-icon class="me-1 text-black" /> Aparatos ortopédicos
            </label>
        </div>
    </div>
</section>

<section class="record-panel record-panel--wide" aria-labelledby="paciente-form-consulta">
    <h2 id="paciente-form-consulta">
        <i class="bi bi-clipboard2-pulse" aria-hidden="true"></i> Contacto de emergencia y motivo de consulta
    </h2>
    <div class="record-panel__body">
        <div class="row g-3">
            <div class="col-sm-6">
                <label for="paciente-contacto-emergencia" class="form-label">Contacto de emergencia</label>
                <input id="paciente-contacto-emergencia" type="text" name="contacto_emergencia" class="form-control"
                       maxlength="255" value="{{ old('contacto_emergencia', $paciente->contacto_emergencia ?? '') }}">
            </div>

            <div class="col-sm-6">
                <label for="paciente-telefono-emergencia" class="form-label">Teléfono de emergencia</label>
                <input id="paciente-telefono-emergencia" type="tel" name="telefono_emergencia" class="form-control"
                       maxlength="50" value="{{ old('telefono_emergencia', $paciente->telefono_emergencia ?? '') }}">
            </div>

            <div class="col-12">
                <label for="paciente-motivo-consulta" class="form-label">Motivo de consulta</label>
                <textarea id="paciente-motivo-consulta" name="motivo_consulta" class="form-control"
                          rows="2">{{ old('motivo_consulta', $paciente->motivo_consulta ?? '') }}</textarea>
            </div>
        </div>
    </div>
</section>

<section class="record-panel record-panel--wide" aria-labelledby="paciente-form-antecedentes">
    <h2 id="paciente-form-antecedentes"><i class="bi bi-heart-pulse" aria-hidden="true"></i> Antecedentes médicos</h2>
    <div class="record-panel__body">
        <div class="row g-3">
            @foreach ([
                'alergias' => ['Alergias', 'Ej. Penicilina, anestesia, alimentos'],
                'tratamiento_medico' => ['Tratamiento médico o medicamentos', 'Medicamentos actuales y dosis'],
                'antecedentes_heredofamiliares' => ['Antecedentes heredofamiliares', 'Ej. Diabetes, hipertensión, cáncer'],
                'antecedentes_patologicos' => ['Antecedentes patológicos', 'Ej. Asma, epilepsia, cardiopatías'],
                'antecedentes_no_patologicos' => ['Antecedentes no patológicos', 'Ej. Tabaquismo, alcohol, actividad física'],
                'enfermedades' => ['Enfermedades relevantes', 'Enfermedades actuales o pasadas'],
                'traumatismos' => ['Traumatismos', 'Ej. Fracturas o golpes importantes'],
                'transfusiones_cirugias' => ['Transfusiones o cirugías', 'Cirugías previas o transfusiones'],
            ] as $campo => [$etiqueta, $ejemplo])
                <div class="col-md-6">
                    <label for="paciente-{{ $campo }}" class="form-label">{{ $etiqueta }}</label>
                    <textarea id="paciente-{{ $campo }}" name="{{ $campo }}" class="form-control"
                              rows="2" placeholder="{{ $ejemplo }}">{{ old($campo, $paciente->{$campo} ?? '') }}</textarea>
                </div>
            @endforeach
        </div>
    </div>
</section>
