@extends('layouts.app')

@section('content')
    <x-record-form id="formEvolucion" title="Registrar nota clínica" icon="bi-file-medical"
                   :subtitle="$cita->paciente->nombre" :back-url="route('citas.index')" back-label="Volver a Citas"
                   :action="route('evolucion.store', $cita)" submit-label="Continuar a firma">
        <section class="record-panel record-panel--wide" aria-labelledby="evolucion-cita">
            <h2 id="evolucion-cita"><i class="bi bi-calendar-check" aria-hidden="true"></i> Datos de la cita</h2>
            <dl class="record-facts">
                <div>
                    <dt>Fecha y hora</dt>
                    <dd>
                        <time datetime="{{ $cita->fecha_hora->toIso8601String() }}">
                            {{ $cita->fecha_hora->format('d/m/Y H:i') }}
                        </time>
                    </dd>
                </div>
                <div>
                    <dt>Motivo</dt>
                    <dd>{{ $cita->motivo }}</dd>
                </div>
            </dl>
        </section>

        <section class="record-panel record-panel--wide" aria-labelledby="evolucion-datos">
            <h2 id="evolucion-datos"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i> Evolución clínica</h2>
            <div class="record-panel__body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="evolucion-diagnostico" class="form-label">Diagnóstico (obligatorio)</label>
                        <textarea id="evolucion-diagnostico" name="diagnostico" class="form-control" rows="3"
                                  required>{{ old('diagnostico') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="evolucion-procedimiento" class="form-label">Procedimiento (obligatorio)</label>
                        <textarea id="evolucion-procedimiento" name="procedimiento" class="form-control" rows="3"
                                  required>{{ old('procedimiento') }}</textarea>
                    </div>

                    <div class="col-12">
                        <label for="evolucion-indicaciones" class="form-label">Indicaciones</label>
                        <textarea id="evolucion-indicaciones" name="indicaciones" class="form-control" rows="2">{{ old('indicaciones') }}</textarea>
                    </div>
                </div>
            </div>
        </section>

        <input type="hidden" name="firma_base64">
    </x-record-form>

    <div class="modal fade" id="modalFirma" tabindex="-1" aria-labelledby="tituloModalFirma">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="tituloModalFirma" class="modal-title fs-5">Firma del paciente</h2>
                </div>

                <div class="modal-body">
                    <p class="mb-3">Acepto tratamiento y evolución descrita</p>
                    <canvas id="canvasFirma" class="signature-pad border rounded bg-white"
                            aria-label="Área de firma del paciente"></canvas>
                    <p id="errorFirma" class="alert alert-danger mt-3 mb-0 d-none" role="alert"></p>
                    <button type="button" class="btn btn-outline-secondary mt-3" id="limpiarFirma" disabled>Limpiar firma</button>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" form="formEvolucion" id="guardarConFirma" disabled>
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Confirmar y guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script>
{
    const form = document.getElementById('formEvolucion');
    const signatureInput = form.elements.firma_base64;
    const modalElement = document.getElementById('modalFirma');
    const modal = new bootstrap.Modal(modalElement);
    const confirmButton = document.getElementById('guardarConFirma');
    const clearButton = document.getElementById('limpiarFirma');
    const errorMessage = document.getElementById('errorFirma');
    let signaturePad;

    const showError = (message) => {
        errorMessage.textContent = message;
        errorMessage.classList.toggle('d-none', !message);
    };

    form.addEventListener('submit', (event) => {
        if (event.submitter !== confirmButton) {
            event.preventDefault();
            modal.show();
            return;
        }

        if (!signaturePad || signaturePad.isEmpty()) {
            event.preventDefault();
            showError(signaturePad
                ? 'La firma del paciente es obligatoria.'
                : 'El área de firma no está disponible. Recarga la página e inténtalo de nuevo.');
            return;
        }

        signatureInput.value = signaturePad.toDataURL('image/png');
        confirmButton.disabled = true;
    });

    modalElement.addEventListener('shown.bs.modal', () => {
        if (typeof window.createSignaturePad !== 'function' || typeof window.SignaturePad !== 'function') {
            showError('El área de firma no está disponible. Recarga la página e inténtalo de nuevo.');
            return;
        }

        signaturePad = window.createSignaturePad(document.getElementById('canvasFirma'));
        confirmButton.disabled = false;
        clearButton.disabled = false;
    });

    modalElement.addEventListener('hidden.bs.modal', () => {
        signaturePad = null;
        signatureInput.value = '';
        confirmButton.disabled = true;
        clearButton.disabled = true;
        showError('');
        form.querySelector('button[type="submit"]').focus();
    });

    clearButton.addEventListener('click', () => {
        if (signaturePad) {
            signaturePad.clear();
            showError('');
        }
    });
}
</script>
@endpush
