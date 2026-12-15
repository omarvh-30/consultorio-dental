@extends('layouts.app')

@section('content')
    <x-record-form id="formResumenClinico"
        :title="$original ? 'Nuevo resumen a partir de una copia' : 'Nuevo resumen clínico'"
        icon="bi-file-earmark-medical" :subtitle="$paciente->nombre"
        :back-url="$desdeMenu ? route('resumenes-clinicos.index') : route('pacientes.resumenes.index', $paciente)" back-label="Volver a Resúmenes"
        :action="route('pacientes.resumenes.store', $paciente)" submit-label="Continuar a firma">
        <section class="record-panel record-panel--wide" aria-labelledby="contenido-oficio">
            <h2 id="contenido-oficio"><i class="bi bi-pencil-square" aria-hidden="true"></i> Datos del oficio</h2>
            <div class="record-panel__body">
                <div class="mb-3">
                    <label class="form-label" for="destinatario">Dirigido a</label>
                    <input class="form-control" type="text" id="destinatario" name="destinatario" maxlength="180"
                           value="{{ old('destinatario', $original?->destinatario) }}" placeholder="A quien corresponda">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="resumen">Resumen clínico</label>
                    <textarea class="form-control" id="resumen" name="resumen" rows="12" maxlength="20000"
                              required>{{ old('resumen', $original?->resumen) }}</textarea>
                </div>
                <button type="submit" class="btn btn-outline-primary" id="vistaPreviaResumen"
                        formaction="{{ route('pacientes.resumenes.vista-previa', $paciente) }}" formtarget="_blank">
                    <i class="bi bi-eye" aria-hidden="true"></i> Vista previa del PDF
                </button>
            </div>
        </section>
        <input type="hidden" name="solicitud" value="{{ old('solicitud', $solicitud) }}">
        @if ($desdeMenu)
            <input type="hidden" name="origen" value="menu">
        @endif
        <input type="hidden" name="firma_base64">
    </x-record-form>

    <div class="modal fade" id="modalFirmaResumen" tabindex="-1" aria-labelledby="tituloFirmaResumen">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="tituloFirmaResumen" class="modal-title fs-5">Firma del odontólogo</h2>
                </div>
                <div class="modal-body">
                    <p>{{ auth()->user()->name }}</p>
                    <canvas id="canvasFirmaResumen" class="signature-pad border rounded bg-white"
                            aria-label="Área de firma del odontólogo"></canvas>
                    <p id="errorFirmaResumen" class="alert alert-danger mt-3 mb-0" role="alert" hidden></p>
                    <button type="button" id="limpiarFirmaResumen" class="btn btn-outline-secondary mt-3" disabled>Limpiar firma</button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formResumenClinico" id="confirmarResumen" class="btn btn-primary" disabled>Confirmar y guardar PDF</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script type="module">
    const form = document.getElementById('formResumenClinico');
    const preview = document.getElementById('vistaPreviaResumen');
    const modalElement = document.getElementById('modalFirmaResumen');
    const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
    const confirm = document.getElementById('confirmarResumen');
    const clear = document.getElementById('limpiarFirmaResumen');
    const error = document.getElementById('errorFirmaResumen');
    let pad;
    let opener;

    form.addEventListener('submit', (event) => {
        if (event.submitter === preview) return;

        if (event.submitter !== confirm) {
            event.preventDefault();
            opener = event.submitter;
            modal.show();
            return;
        }

        if (!pad || pad.isEmpty()) {
            event.preventDefault();
            error.textContent = 'Firma el documento para guardarlo.';
            error.hidden = false;
            return;
        }

        form.elements.firma_base64.value = pad.toDataURL('image/png');
    });

    modalElement.addEventListener('shown.bs.modal', () => {
        if (typeof window.createSignaturePad !== 'function' || typeof window.SignaturePad !== 'function') {
            error.textContent = 'El área de firma no está disponible. Vuelve a abrir la firma.';
            error.hidden = false;
            return;
        }
        pad = window.createSignaturePad(document.getElementById('canvasFirmaResumen'));
        confirm.disabled = false;
        clear.disabled = false;
    });

    modalElement.addEventListener('hidden.bs.modal', () => {
        pad = null;
        form.elements.firma_base64.value = '';
        confirm.disabled = true;
        clear.disabled = true;
        error.hidden = true;
        opener?.focus();
    });

    clear.addEventListener('click', () => {
        pad?.clear();
        error.hidden = true;
    });
</script>
@endpush
