@props(['group' => null])

<span @class(['record-pill', 'text-break', 'grupo-paciente-etiqueta' => $group])
      @if ($group) style="--grupo-color: {{ $group->colorDeEtiqueta() }}" @endif>
    @if ($group)
        <span class="grupo-paciente-muestra" aria-hidden="true"></span>
    @endif
    {{ $group?->nombre ?? 'Sin grupo' }}
</span>
