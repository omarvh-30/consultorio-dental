@php
    use App\Models\ImagenClinica;
    use App\Support\ArchivosClinicos;
@endphp
<div id="nuevaImagenClinica" class="modal fade" tabindex="-1" aria-labelledby="nueva-imagen-titulo">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <form class="modal-content record-form" action="{{ route('imagenes-clinicas.store', $paciente) }}"
              method="post" enctype="multipart/form-data" data-imagen-clinica
              data-maximo-origen="{{ ArchivosClinicos::MAXIMO_ORIGEN_MB }}"
              data-umbral="{{ ArchivosClinicos::UMBRAL_MB }}"
              data-maximo-vista="{{ ArchivosClinicos::MAXIMO_VISTA_MB }}"
              data-limite-php="{{ \Symfony\Component\HttpFoundation\File\UploadedFile::getMaxFilesize() }}">
            @csrf
            <div class="modal-header imagen-clinica-alta-header">
                <span class="imagen-clinica-alta-icono" aria-hidden="true"><i class="bi bi-image"></i></span>
                <h2 class="modal-title fs-5" id="nueva-imagen-titulo">Agregar imagen clínica</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body imagen-clinica-alta-cuerpo">
                <div class="alert alert-danger" data-error-imagen role="alert" hidden></div>
                <div class="imagen-clinica-alta-archivo">
                    <span class="imagen-clinica-alta-icono d-none d-sm-grid" aria-hidden="true"><i class="bi bi-cloud-arrow-up"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <label class="form-label" for="imagen-clinica-archivo">Archivo de imagen</label>
                        <input id="imagen-clinica-archivo" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp"
                               aria-describedby="imagen-clinica-formatos" data-archivo-clinico required>
                        <div id="imagen-clinica-formatos" class="form-text">
                            JPG, PNG o WebP hasta 100 MB. Los archivos de más de 5 MB se optimizan a 2 MB o menos.
                        </div>
                        <p class="small mb-0 text-primary" data-estado-imagen role="status"></p>
                    </div>
                </div>

                <fieldset class="imagen-clinica-alta-datos">
                    <legend class="h6 mb-3">Datos clínicos</legend>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="imagen-clinica-tipo">Tipo de imagen</label>
                            <select id="imagen-clinica-tipo" class="form-select" name="tipo" required>
                                @foreach (ImagenClinica::TIPOS as $clave => $nombre)
                                    <option value="{{ $clave }}" @selected(old('tipo', $tratamientoImagen === 'radiografias' ? 'radiografia' : 'foto') === $clave)>{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="imagen-clinica-fecha">Fecha de captura</label>
                            <input id="imagen-clinica-fecha" type="date" class="form-control" name="fecha" value="{{ old('fecha') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="imagen-clinica-destino">¿A qué pertenece?</label>
                            <select id="imagen-clinica-destino" class="form-select" name="destino" data-buscar-tratamiento required>
                                <option value="">Selecciona un destino</option>
                                <optgroup label="Registro clínico">
                                    <option value="diente" @selected($tratamientoImagen === 'diente')>Diente específico</option>
                                    <option value="estudio" data-solo-radiografia @selected($tratamientoImagen === 'radiografias')>Estudio radiográfico</option>
                                    @if ($citaConsulta)
                                        <option value="cita:{{ $citaConsulta->id }}" @selected(!$tratamientoImagen)>
                                            Cita del {{ $citaConsulta->fecha_hora->format('d/m/Y H:i') }}
                                        </option>
                                    @endif
                                </optgroup>
                                @include('pacientes.imagenes.opciones-tratamiento', ['seleccionImagen' => $tratamientoImagen])
                            </select>
                        </div>
                        <div class="col-sm-6" data-campo-etapa hidden>
                            <label class="form-label" for="imagen-clinica-etapa">Etapa</label>
                            <select id="imagen-clinica-etapa" class="form-select" name="etapa" disabled>
                                <option value="">Sin etapa</option>
                                @foreach (ImagenClinica::ETAPAS as $clave => $nombre)
                                    <option value="{{ $clave }}">{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6" data-campo-diente hidden>
                            <label class="form-label" for="imagen-clinica-diente">Diente</label>
                            <input id="imagen-clinica-diente" type="text" class="form-control" name="diente"
                                   inputmode="numeric" maxlength="2" pattern="[1-4][1-8]|[5-8][1-5]" placeholder="Ej. 36"
                                   title="Escribe el número de dos dígitos del odontograma" disabled>
                        </div>
                        <div class="col-sm-6" data-campo-radiografia hidden>
                            <label class="form-label" for="imagen-clinica-radiografia">Tipo de radiografía</label>
                            <select id="imagen-clinica-radiografia" class="form-select" name="tipo_radiografia" disabled>
                                <option value="">Selecciona el tipo</option>
                                @foreach (ImagenClinica::TIPOS_RADIOGRAFIA as $clave => $nombre)
                                    <option value="{{ $clave }}">{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="imagen-clinica-descripcion">Descripción</label>
                            <textarea id="imagen-clinica-descripcion" class="form-control" name="descripcion" maxlength="250"
                                      rows="2">{{ old('descripcion') }}</textarea>
                        </div>
                    </div>
                </fieldset>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1" aria-hidden="true"></i> Guardar imagen
                </button>
            </div>
        </form>
    </div>
</div>
