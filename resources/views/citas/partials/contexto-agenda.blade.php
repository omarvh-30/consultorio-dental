@foreach ($contextoAgenda ?? [] as $clave => $valor)
    @if (is_array($valor))
        @foreach ($valor as $filtro => $seleccion)
            <input type="hidden" name="{{ $clave }}[{{ $filtro }}]" value="{{ $seleccion }}">
        @endforeach
    @else
        <input type="hidden" name="{{ $clave }}" value="{{ $valor }}">
    @endif
@endforeach
