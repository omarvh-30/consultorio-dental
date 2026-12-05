<div class="modal fade" id="modalConfirmarSeguimientoProtesis" tabindex="-1"
     aria-labelledby="tituloConfirmarSeguimientoProtesis">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header bg-success bg-opacity-10">
                <h5 id="tituloConfirmarSeguimientoProtesis" class="modal-title fw-semibold">Confirmación del seguimiento</h5>
            </div>

            <div class="modal-body">
                <dl class="row mb-3">
                    <dt class="col-sm-4">Etapa clínica</dt>
                    <dd class="col-sm-8" data-resumen="etapa"></dd>
                    <dt class="col-sm-4">Fecha</dt>
                    <dd class="col-sm-8" data-resumen="fecha"></dd>
                    <dt class="col-sm-4">Pago de la sesión</dt>
                    <dd class="col-sm-8 fw-semibold" data-resumen="pago"></dd>
                    <dt class="col-sm-4">Observaciones</dt>
                    <dd class="col-sm-8 text-break mb-0" style="white-space: pre-wrap" data-resumen="descripcion"></dd>
                </dl>

                <hr>
                <p class="small">Confirmo la atención de esta sesión y, si corresponde, el pago indicado.</p>
                <input type="hidden" name="firma" form="formSeguimientoProtesis">
                <p class="fw-semibold mb-2">Firma del paciente</p>
                <canvas class="signature-pad signature-pad--compact border rounded bg-white"
                        aria-label="Área para firmar el seguimiento"></canvas>
                <p class="alert alert-danger d-none mt-2 mb-0" data-error-firma role="alert"></p>
                <button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-limpiar-firma>Limpiar firma</button>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success" form="formSeguimientoProtesis">Confirmar y guardar</button>
            </div>
        </div>
    </div>
</div>
