@foreach (\App\Models\ImagenClinica::TRATAMIENTOS as $tipoGrupo => $etiquetaGrupo)
    @php($opcionesGrupo = array_filter($tratamientosImagen, fn ($clave) => str_starts_with($clave, $tipoGrupo.':'), ARRAY_FILTER_USE_KEY))
    @if ($opcionesGrupo)
        <optgroup label="{{ $etiquetaGrupo }}">
            @foreach ($opcionesGrupo as $clave => $nombre)
                <option value="{{ $clave }}" @selected($seleccionImagen === $clave)
                        data-comparacion="{{ \App\Models\ImagenClinica::permiteEtapa($clave) ? 'si' : 'no' }}">{{ $nombre }}</option>
            @endforeach
        </optgroup>
    @endif
@endforeach
