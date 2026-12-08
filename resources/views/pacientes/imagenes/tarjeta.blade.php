@php
    use App\Models\ImagenClinica;

    $tipoImagen = ImagenClinica::TIPOS[$imagen->tipo];
    $subtipo = ImagenClinica::TIPOS_RADIOGRAFIA[$imagen->tipo_radiografia] ?? null;
    $tituloImagen = $imagen->descripcion ?: ($subtipo ?? $tipoImagen);
    $urlArchivo = fn ($version) => route('imagenes-clinicas.archivo', [$paciente, $imagen, $version]);
@endphp
<figure class="imagen-clinica-card">
    <a class="imagen-clinica-miniatura" href="{{ $urlArchivo('vista') }}" target="_blank" rel="noopener noreferrer"
       data-ver-imagen="{{ $tituloImagen }}" aria-label="Abrir {{ $tituloImagen }}">
        <img src="{{ $urlArchivo('miniatura') }}" loading="lazy" alt="">
        <span class="imagen-clinica-ampliar" aria-hidden="true"><i class="bi bi-arrows-angle-expand"></i></span>
    </a>
    <figcaption class="imagen-clinica-datos">
        <p class="imagen-clinica-titulo">{{ $tituloImagen }}</p>
        <div class="small text-body-secondary">{{ $imagen->fecha?->format('d/m/Y') ?? 'Fecha sin registrar' }}</div>
        @if ($imagen->diente || $subtipo || $imagen->cita_id)
            <div class="d-flex flex-wrap gap-1 mt-2">
                @if ($imagen->diente)
                    <span class="badge rounded-pill text-bg-secondary">Diente {{ $imagen->diente }}</span>
                @endif
                @if ($subtipo && $subtipo !== $tituloImagen)
                    <span class="badge rounded-pill text-bg-secondary">{{ $subtipo }}</span>
                @endif
                @if ($imagen->cita_id)
                    <span class="badge rounded-pill text-bg-secondary">Cita #{{ $imagen->cita_id }}</span>
                @endif
            </div>
        @endif
        @foreach ($imagen->vinculos as $vinculo)
            @if (isset($tratamientosImagen[$vinculo->tratamiento]) && ($tratamientoImagen === $vinculo->tratamiento || !isset($tratamientosImagen[$tratamientoImagen])))
                <div class="small mt-2">
                    @if ($tratamientoImagen !== $vinculo->tratamiento)
                        <a href="{{ route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'imagenes', 'tratamiento' => $vinculo->tratamiento, 'cita' => $citaConsulta?->id]) }}"
                           data-abrir-galeria>{{ $tratamientosImagen[$vinculo->tratamiento] }}</a>
                    @endif
                    @if ($vinculo->etapa && ImagenClinica::permiteEtapa($vinculo->tratamiento))
                        <span class="badge rounded-pill text-bg-secondary">{{ ImagenClinica::ETAPAS[$vinculo->etapa] }}</span>
                    @endif
                </div>
            @endif
        @endforeach
        @if ($imagen->original)
            <a class="small d-inline-block mt-2" href="{{ $urlArchivo('original') }}" target="_blank" rel="noopener noreferrer"
               data-ver-imagen="{{ $tituloImagen }}">Ver original</a>
        @endif
    </figcaption>
</figure>
