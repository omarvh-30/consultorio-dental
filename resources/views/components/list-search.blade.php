@props(['formId', 'routeName', 'searchLabel', 'placeholder', 'filters', 'activeLabels', 'total', 'singular', 'plural'])

<div class="card shadow-soft mb-4">
    <div class="card-body">
        <form id="{{ $formId }}" method="GET" action="{{ route($routeName) }}" role="search" aria-label="{{ $searchLabel }}"
              data-live-search
              @class(['list-search', 'list-search--simple' => !isset($shortcuts)])>
            {{ $hidden ?? '' }}

            <div class="list-search__bar">
                <label for="{{ $formId }}-q" class="visually-hidden">{{ $searchLabel }}</label>
                <input id="{{ $formId }}-q" type="search" name="q" class="form-control"
                       value="{{ $filters['q'] ?? '' }}" placeholder="{{ $placeholder }}" maxlength="255"
                       aria-controls="{{ $formId }}-resultados">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search d-none d-lg-inline me-1" aria-hidden="true"></i> Buscar
                </button>
            </div>

            <div class="list-search__controls">
                <div @class(['d-flex flex-wrap align-items-center gap-2', 'd-lg-none' => !isset($shortcuts)])>
                    {{ $shortcuts ?? '' }}
                    <button type="button" class="btn btn-outline-secondary d-lg-none"
                            data-bs-toggle="collapse" data-bs-target="#{{ $formId }}-filtros"
                            aria-controls="{{ $formId }}-filtros" aria-expanded="false">
                        <i class="bi bi-sliders me-1" aria-hidden="true"></i> Filtros
                    </button>
                </div>

                <div id="{{ $formId }}-filtros" class="collapse d-lg-block list-search__extra">
                    <div class="list-search__fields">
                        {{ $slot }}
                        <button type="submit" class="btn btn-outline-primary d-lg-none">Aplicar filtros</button>
                    </div>
                </div>
            </div>
        </form>

        <p id="{{ $formId }}-estado" class="small text-muted mt-2 mb-0 list-search__status" role="status"></p>

        @fragment('resumen-busqueda')
        <div id="{{ $formId }}-resumen" class="list-search__summary mt-3 pt-3 border-top" aria-live="polite">
            <p class="small text-muted mb-0">{{ $total }} {{ $total === 1 ? $singular : $plural }}</p>

            @if ($filters)
                <ul class="d-flex flex-wrap align-items-center list-unstyled gap-2 mb-0" aria-label="Filtros activos">
                    @foreach ($activeLabels as $field => $label)
                        <li class="mw-100">
                            <a href="{{ route($routeName, \Illuminate\Support\Arr::except($filters, $field)) }}"
                               class="btn btn-outline-secondary btn-sm list-search__chip" aria-label="Quitar filtro {{ $label }}">
                                <span>{{ $label }}</span>
                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                            </a>
                        </li>
                    @endforeach
                    <li><a href="{{ route($routeName) }}" class="btn btn-link btn-sm">Limpiar filtros</a></li>
                </ul>
            @endif
        </div>
        @endfragment
    </div>
</div>
