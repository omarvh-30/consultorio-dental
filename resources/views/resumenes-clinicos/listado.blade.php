@if (session('success'))
    <p class="alert alert-success" role="status">{{ session('success') }}</p>
@endif

<section class="record-panel" aria-labelledby="resumenes-emitidos">
    <h2 id="resumenes-emitidos"><i class="bi bi-files" aria-hidden="true"></i> Oficios emitidos</h2>
    <div class="record-panel__body">
        @forelse ($resumenes as $documento)
            @php($titular = $paciente ?? $documento->paciente)
            <article class="border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="text-break">
                    <h3 class="h6 mb-1">{{ $documento->destinatario }}</h3>
                    @if (!isset($paciente))
                        <a href="{{ route('pacientes.resumenes.index', $titular) }}">{{ $titular->nombre }}</a>
                        @if ($titular->grupo)
                            <span class="text-body-secondary">· {{ $titular->grupo->nombre }}</span>
                        @endif
                    @endif
                    <p class="text-body-secondary small mb-0">
                        <time datetime="{{ $documento->emitido_en->toIso8601String() }}">{{ $documento->emitido_en->format('d/m/Y H:i') }}</time>
                        · {{ $documento->odontologo }}
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('pacientes.resumenes.pdf', [$titular, $documento]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Ver PDF
                    </a>
                    <a href="{{ route('pacientes.resumenes.pdf', [$titular, $documento, 'descargar' => 1]) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-download" aria-hidden="true"></i> Descargar PDF
                    </a>
                    @isset($paciente)
                        <a href="{{ route('pacientes.resumenes.copiar', [$titular, $documento]) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-copy" aria-hidden="true"></i> Copiar como nuevo
                        </a>
                    @endisset
                </div>
            </article>
        @empty
            <p class="text-body-secondary mb-0">Sin resúmenes clínicos emitidos.</p>
        @endforelse
        @if ($resumenes->hasPages())
            <div class="mt-3">{{ $resumenes->links() }}</div>
        @endif
    </div>
</section>
