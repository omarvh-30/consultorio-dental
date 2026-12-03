<div class="modal fade" id="modalInformacionProtesis" tabindex="-1" aria-labelledby="tituloInformacionProtesis">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 id="tituloInformacionProtesis" class="modal-title text-dark">Información de la sesión</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-2">
                    <dt class="col-4">Etapa clínica</dt>
                    <dd class="col-8" data-info="etapa"></dd>
                    <dt class="col-4">Fecha</dt>
                    <dd class="col-8" data-info="fecha"></dd>
                    <dt class="col-4">Pago</dt>
                    <dd class="col-8 fw-semibold" data-info="pago"></dd>
                    <dt class="col-4">Observaciones</dt>
                    <dd class="col-8 text-break" style="white-space: pre-wrap" data-info="descripcion"></dd>
                </dl>

                <div class="border-top pt-3 d-none" data-firma-guardada>
                    <h6>Firma del paciente</h6>
                    <img class="img-fluid border rounded bg-white" alt="Firma del paciente registrada en la sesión"
                         style="max-height: 180px;">
                </div>

                <p class="alert alert-danger d-none" data-error-firma role="alert"></p>
                <button type="button" class="btn btn-primary d-none" data-firmar-pago>
                    <i class="fa-solid fa-signature me-1"></i>
                    Firmar pago
                </button>

                <form method="POST" class="d-none border-top pt-3" data-form-firma>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="firma">
                    <p>Confirmo que realicé el pago indicado para esta sesión de prótesis.</p>
                    <label for="canvasFirmaProtesis" class="form-label fw-semibold">Firma del paciente</label>
                    <canvas id="canvasFirmaProtesis" class="d-block w-100 border rounded bg-white"
                            style="height: 180px; touch-action: none;" aria-label="Área para dibujar la firma"></canvas>
                    <div class="d-flex justify-content-between flex-wrap gap-2 mt-3">
                        <button type="button" class="btn btn-secondary" data-limpiar-firma>Limpiar firma</button>
                        <button type="submit" class="btn btn-success">Guardar firma</button>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-volver-seguimientos>
                    Volver a seguimientos
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const modal = document.getElementById('modalInformacionProtesis');
        const firmaGuardada = modal.querySelector('[data-firma-guardada]');
        const imagenFirma = firmaGuardada.querySelector('img');
        const botonFirmar = modal.querySelector('[data-firmar-pago]');
        const formulario = modal.querySelector('[data-form-firma]');
        const error = modal.querySelector('[data-error-firma]');
        const seguimientoSeleccionado = @js(session('protesis_seguimiento_id'));
        const errorGuardado = @js($errors->protesisFirma->first('firma'));

        const configurarFirma = (formulario, contenedor, campoError) => {
            const canvas = contenedor.querySelector('canvas');
            const botonGuardar = contenedor.querySelector('[type="submit"]');
            let firma;

            const mostrarError = (mensaje) => {
                campoError.textContent = mensaje;
                campoError.classList.toggle('d-none', !mensaje);
            };

            contenedor.querySelector('[data-limpiar-firma]').addEventListener('click', () => {
                firma?.clear();
                if (firma) mostrarError('');
            });

            formulario.addEventListener('submit', (evento) => {
                if (evento.submitter !== botonGuardar) return;

                if (botonGuardar.disabled || !firma || firma.isEmpty()) {
                    evento.preventDefault();
                    if (!botonGuardar.disabled) mostrarError('La firma del paciente es obligatoria.');
                    return;
                }

                formulario.elements.firma.value = firma.toDataURL('image/png');
                botonGuardar.disabled = true;
            });

            return {
                mostrarError,
                iniciar() {
                    if (typeof SignaturePad === 'undefined') {
                        mostrarError('No se pudo cargar el área de firma. Recarga la página e inténtalo de nuevo.');
                        return;
                    }

                    const escala = Math.max(window.devicePixelRatio || 1, 1);
                    canvas.width = canvas.offsetWidth * escala;
                    canvas.height = canvas.offsetHeight * escala;
                    canvas.getContext('2d').scale(escala, escala);
                    firma = new SignaturePad(canvas);
                },
                liberar() {
                    firma?.off();
                    firma = null;
                    formulario.elements.firma.value = '';
                    botonGuardar.disabled = false;
                    mostrarError('');
                },
            };
        };

        const firmaAnterior = configurarFirma(formulario, formulario, error);
        const nuevoPaso = document.getElementById('formSeguimientoProtesis');

        if (nuevoPaso) {
            const modalSeguimiento = nuevoPaso.closest('.modal');
            const confirmacion = document.getElementById('modalConfirmarSeguimientoProtesis');
            const confirmarYGuardar = confirmacion.querySelector('[type="submit"]');
            const firmaNueva = configurarFirma(nuevoPaso, confirmacion, confirmacion.querySelector('[data-error-firma]'));

            confirmacion.addEventListener('shown.bs.modal', firmaNueva.iniciar);
            confirmacion.addEventListener('hidden.bs.modal', firmaNueva.liberar);

            nuevoPaso.addEventListener('submit', (evento) => {
                if (evento.submitter === confirmarYGuardar) return;

                evento.preventDefault();
                const {tipo_evento, fecha, pago, descripcion} = nuevoPaso.elements;
                const resumen = {
                    etapa: tipo_evento.selectedOptions[0].textContent,
                    fecha: fecha.value.split('-').reverse().join('/'),
                    pago: Number(pago.value).toLocaleString('es-MX', {style: 'currency', currency: 'MXN'}),
                    descripcion: descripcion.value.trim() || 'Sin observaciones.',
                };

                confirmacion.querySelectorAll('[data-resumen]').forEach((campo) => {
                    campo.textContent = resumen[campo.dataset.resumen];
                });

                modalSeguimiento.addEventListener('hidden.bs.modal', () => {
                    bootstrap.Modal.getOrCreateInstance(confirmacion).show();
                }, {once: true});
                bootstrap.Modal.getOrCreateInstance(modalSeguimiento).hide();
            });
        }

        modal.addEventListener('show.bs.modal', (evento) => {
            const datos = evento.relatedTarget.dataset;

            modal.querySelectorAll('[data-info]').forEach((campo) => {
                campo.textContent = datos[campo.dataset.info] || '—';
            });
            modal.querySelector('[data-volver-seguimientos]').dataset.bsTarget = datos.seguimientosModal;

            firmaGuardada.classList.toggle('d-none', !datos.firma);
            if (datos.firma) {
                imagenFirma.src = datos.firma;
            } else {
                imagenFirma.removeAttribute('src');
            }

            botonFirmar.classList.toggle('d-none', !datos.urlFirma);
            formulario.classList.add('d-none');
            formulario.setAttribute('action', datos.urlFirma || '');
            firmaAnterior.mostrarError(datos.seguimientoId === String(seguimientoSeleccionado) ? errorGuardado : '');
        });

        botonFirmar.addEventListener('click', () => {
            firmaAnterior.mostrarError('');
            botonFirmar.classList.add('d-none');
            formulario.classList.remove('d-none');
            firmaAnterior.iniciar();
        });

        modal.addEventListener('hidden.bs.modal', firmaAnterior.liberar);

        const botonInformacion = Array.from(document.querySelectorAll('[data-seguimiento-id]'))
            .find((boton) => boton.dataset.seguimientoId === String(seguimientoSeleccionado));

        if (botonInformacion) {
            const tab = document.querySelector('[data-bs-target="#protesis"]');
            bootstrap.Tab.getOrCreateInstance(tab).show();
            bootstrap.Modal.getOrCreateInstance(modal).show(botonInformacion);
        }
    })();
</script>
@endpush
