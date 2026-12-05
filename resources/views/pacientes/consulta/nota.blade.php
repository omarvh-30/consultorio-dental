<div class="modal fade" id="consulta-nota" tabindex="-1" aria-labelledby="consulta-nota-titulo">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down ms-sm-auto me-sm-3">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="consulta-nota-titulo">Nota clínica</h2>
                    <p class="small text-muted mb-0">{{ $paciente->nombre }} · {{ $citaConsulta->fecha_hora->format('d/m/Y H:i') }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            @if ($citaConsulta->evolucion)
                <div class="modal-body">
                    <dl class="record-facts record-facts--notes">
                        @include('citas.datos-evolucion', ['evolucion' => $citaConsulta->evolucion])
                    </dl>
                    @if ($citaConsulta->evolucion->firma)
                        <h3 class="fs-6 mt-3">Firma del paciente</h3>
                        <img class="img-fluid border rounded bg-white" style="max-height: 120px"
                             src="{{ $citaConsulta->evolucion->firma->firma_base64 }}" alt="Firma del paciente">
                    @endif
                </div>
            @else
                <form class="d-flex flex-column overflow-hidden" method="POST" data-consulta-nota
                      action="{{ route('evolucion.store', $citaConsulta) }}">
                    @csrf
                    <input type="hidden" name="desde_consulta" value="1">
                    <input type="hidden" name="firma_base64">
                    @include('citas.partials.contexto-agenda', ['contextoAgenda' => $contextoConsulta])
                    <div class="modal-body">
                        @if (session('consulta_nota') === $citaConsulta->id && $errors->any())
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div data-nota-campos>
                            @include('evolucion.campos')
                        </div>
                        <div data-nota-firma hidden>
                            <p>Firma del paciente para confirmar la nota clínica.</p>
                            <canvas class="signature-pad border rounded bg-white" aria-label="Firma del paciente"></canvas>
                            <button class="btn btn-outline-secondary btn-sm mt-2" type="button" data-nota-limpiar>Limpiar firma</button>
                        </div>
                        <p data-nota-error class="text-danger small mt-2 mb-0" role="alert" hidden></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" data-nota-continuar>Continuar a firma</button>
                        <button type="submit" class="btn btn-success" data-nota-confirmar hidden>Confirmar y guardar</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>

@if (!$citaConsulta->evolucion)
    @push('scripts')
        <script>
            (() => {
                const modal = document.getElementById('consulta-nota');
                const form = modal.querySelector('[data-consulta-nota]');
                const campos = form.querySelector('[data-nota-campos]');
                const firmaPanel = form.querySelector('[data-nota-firma]');
                const continuar = form.querySelector('[data-nota-continuar]');
                const confirmar = form.querySelector('[data-nota-confirmar]');
                const error = form.querySelector('[data-nota-error]');
                let firma;

                const mostrarError = mensaje => {
                    error.textContent = mensaje;
                    error.hidden = !mensaje;
                };

                form.addEventListener('submit', event => {
                    if (event.submitter === confirmar) {
                        if (!firma || firma.isEmpty()) {
                            event.preventDefault();
                            mostrarError('La firma del paciente es obligatoria.');
                            return;
                        }

                        form.elements.firma_base64.value = firma.toDataURL('image/png');
                        confirmar.disabled = true;
                        return;
                    }

                    event.preventDefault();
                    if (typeof window.createSignaturePad !== 'function' || typeof window.SignaturePad !== 'function') {
                        mostrarError('El área de firma no está disponible. Recarga la página e inténtalo de nuevo.');
                        return;
                    }

                    mostrarError('');
                    campos.hidden = true;
                    firmaPanel.hidden = false;
                    continuar.hidden = true;
                    confirmar.hidden = false;
                    firma = window.createSignaturePad(firmaPanel.querySelector('canvas'));
                    confirmar.focus();
                });

                form.querySelector('[data-nota-limpiar]').addEventListener('click', () => {
                    firma.clear();
                    mostrarError('');
                });

                modal.addEventListener('hidden.bs.modal', () => {
                    firma = null;
                    form.reset();
                    campos.hidden = false;
                    firmaPanel.hidden = true;
                    continuar.hidden = false;
                    confirmar.hidden = true;
                    confirmar.disabled = false;
                    mostrarError('');
                });

            })();
        </script>
    @endpush
@endif

@push('scripts')
    <script>
        {
            const notaConsulta = document.getElementById('consulta-nota');
            if (window.location.hash === '#consulta-nota' || @js(session('consulta_nota') === $citaConsulta->id && $errors->any())) {
                bootstrap.Modal.getOrCreateInstance(notaConsulta).show();
            }
            notaConsulta.addEventListener('hidden.bs.modal', () => {
                if (window.location.hash === '#consulta-nota') {
                    history.replaceState(history.state, '', window.location.pathname + window.location.search);
                }
            });
        }
    </script>
@endpush
