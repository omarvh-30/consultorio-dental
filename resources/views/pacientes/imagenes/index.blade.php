@php
    use App\Models\ImagenClinica;

    $fotosComparacion = ImagenClinica::permiteEtapa($tratamientoImagen)
        ? $imagenesVisibles->toBase()->where('tipo', 'foto')->groupBy(fn ($imagen) => $imagen->vinculos->firstWhere('tratamiento', $tratamientoImagen)->etapa)
        : collect();
    $fotosPorEtapa = [
        'antes' => $fotosComparacion->get('antes', collect())->values(),
        'despues' => $fotosComparacion->get('despues', collect())->values(),
    ];
    $comparadas = $fotosPorEtapa['antes']->concat($fotosPorEtapa['despues'])->pluck('id');
    $filasComparacion = max($fotosPorEtapa['antes']->count(), $fotosPorEtapa['despues']->count());
@endphp

<div class="card imagenes-clinicas border-0 shadow-sm">
    <div class="card-body p-3 p-lg-4">
        <p class="alert alert-success mb-3" data-confirmacion-imagen role="status" hidden></p>

        <header class="ortho-summary imagenes-clinicas-barra">
            <span class="ortho-avatar flex-shrink-0" aria-hidden="true"><i class="bi bi-images"></i></span>
            <div class="ortho-main">
                <h2 class="ortho-value h5 mb-1">Imágenes clínicas</h2>
                <p class="small text-body-secondary mb-0">
                    {{ $filtrosImagen[$tratamientoImagen] ?? 'Radiografías y fotos del paciente' }}
                </p>
            </div>
            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal"
                    data-bs-target="#nuevaImagenClinica" data-agregar-imagen>
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Agregar imagen
            </button>
        </header>

        <div class="imagenes-clinicas-filtro">
            <label class="form-label mb-1 small fw-semibold" for="filtro-imagen-tratamiento">Mostrar imágenes de</label>
            <select id="filtro-imagen-tratamiento" class="form-select" data-filtro-galeria data-buscar-tratamiento>
                <option value="">Todas las imágenes</option>
                <optgroup label="Registro clínico">
                    @foreach (ImagenClinica::FILTROS as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($tratamientoImagen === $clave)>{{ $nombre }}</option>
                    @endforeach
                </optgroup>
                @include('pacientes.imagenes.opciones-tratamiento', ['seleccionImagen' => $tratamientoImagen])
            </select>
        </div>

        @if ($filasComparacion > 0)
            <section class="imagenes-clinicas-seccion" aria-labelledby="comparar-imagenes">
                <h3 class="h6 mb-3" id="comparar-imagenes">Comparación del tratamiento</h3>
                <div class="imagenes-clinicas-comparacion">
                    @foreach ($fotosPorEtapa as $etapa => $fotos)
                        <h4 class="imagenes-clinicas-etapa" id="comparacion-{{ $etapa }}">{{ ImagenClinica::ETAPAS[$etapa] }}</h4>
                    @endforeach
                    @for ($fila = 0; $fila < $filasComparacion; $fila++)
                        @foreach ($fotosPorEtapa as $etapa => $fotos)
                            <div class="imagenes-clinicas-par" role="group" aria-labelledby="comparacion-{{ $etapa }}">
                                @if ($imagen = $fotos->get($fila))
                                    @include('pacientes.imagenes.tarjeta')
                                @else
                                    <p class="imagenes-clinicas-par-vacio">Sin foto registrada.</p>
                                @endif
                            </div>
                        @endforeach
                    @endfor
                </div>
            </section>
        @endif

        @foreach (['radiografia' => 'Radiografías', 'foto' => 'Fotos clínicas'] as $tipo => $titulo)
            @php($archivosGrupo = $imagenesVisibles->where('tipo', $tipo)->whereNotIn('id', $comparadas))
            @if (($tratamientoImagen === 'radiografias' && $tipo === 'foto') || ($tipo === 'foto' && $comparadas->isNotEmpty() && $archivosGrupo->isEmpty()))
                @continue
            @endif
            <section class="imagenes-clinicas-seccion" aria-labelledby="imagenes-{{ $tipo }}">
                <h3 class="h6 mb-3" id="imagenes-{{ $tipo }}">{{ $titulo }}</h3>
                @if ($archivosGrupo->isEmpty())
                    <p class="imagenes-clinicas-vacio small text-body-secondary mb-0">Sin imágenes registradas.</p>
                @else
                    <div class="imagenes-clinicas-rejilla">
                        @foreach ($archivosGrupo as $imagen)
                            @include('pacientes.imagenes.tarjeta')
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</div>

@include('pacientes.imagenes.formulario')
