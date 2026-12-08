const galeria = document.querySelector('[data-galeria-clinica]');

if (galeria) {
    const pestaña = document.getElementById('imagenes-tab');
    const contenido = galeria.querySelector('[data-contenido-galeria]');
    const error = galeria.querySelector('[data-error-galeria]');
    let tratamientoActual = new URL(location.href).searchParams.get('tratamiento') ?? '';
    let solicitud;

    function urlGaleria(tratamiento) {
        const url = new URL(galeria.dataset.galeriaUrl);
        if (tratamiento) url.searchParams.set('tratamiento', tratamiento);
        return url;
    }

    function configurarGaleria() {
        const jquery = window.jQuery;
        for (const selector of contenido.querySelectorAll('[data-buscar-tratamiento]')) {
            if (!jquery?.fn.select2) continue;
            const modal = selector.closest('.modal');
            jquery(selector).select2({
                width: '100%',
                dropdownCssClass: 'imagenes-clinicas-dropdown',
                language: { noResults: () => 'Sin coincidencias' },
                templateResult: (opcion) => opcion.element?.hidden ? null : opcion.text,
                ...(modal ? { dropdownParent: jquery(modal) } : {}),
            }).on('change', () => selector.dispatchEvent(new CustomEvent('seleccion-clinica')));
        }

        const filtro = contenido.querySelector('[data-filtro-galeria]');
        const filtrar = () => {
            if (filtro.value !== tratamientoActual || solicitud) cargar(filtro.value, { enfocarFiltro: true });
        };
        filtro?.addEventListener('change', filtrar);
        filtro?.addEventListener('seleccion-clinica', filtrar);

        const form = contenido.querySelector('[data-imagen-clinica]');
        if (form) configurarCarga(form, ({ message, filtro }) => cargar(filtro ?? '', { mensaje: message }));
    }

    async function cargar(tratamiento, { mensaje, enfocarFiltro } = {}) {
        solicitud?.abort();
        const consulta = new AbortController();
        solicitud = consulta;
        galeria.setAttribute('aria-busy', 'true');
        error.hidden = true;
        const agregar = contenido.querySelector('[data-agregar-imagen]');
        if (agregar) agregar.disabled = true;

        try {
            const url = urlGaleria(tratamiento);
            url.searchParams.set('_galeria', '1');
            const respuesta = await fetch(url, { signal: consulta.signal, headers: { Accept: 'text/html' } });
            if (!respuesta.ok || respuesta.redirected) throw new Error();
            const html = await respuesta.text();
            if (consulta.signal.aborted) return;

            const posicion = window.scrollY;
            if (window.jQuery?.fn.select2) {
                window.jQuery(contenido).find('.select2-hidden-accessible').select2('destroy');
            }
            contenido.innerHTML = html;
            tratamientoActual = tratamiento;
            configurarGaleria();
            if (enfocarFiltro) {
                const filtro = contenido.querySelector('[data-filtro-galeria]');
                (filtro?.nextElementSibling?.querySelector('.select2-selection') ?? filtro)?.focus({ preventScroll: true });
            }
            if (mensaje) {
                const confirmacion = contenido.querySelector('[data-confirmacion-imagen]');
                confirmacion.textContent = mensaje;
                confirmacion.hidden = false;
            }
            window.scrollTo({ top: posicion, behavior: 'instant' });
        } catch (fallo) {
            if (fallo.name === 'AbortError') return;
            const filtro = contenido.querySelector('[data-filtro-galeria]');
            if (filtro) {
                filtro.value = tratamientoActual;
                window.jQuery?.(filtro).trigger('change.select2');
            }
            error.textContent = 'No pudimos actualizar las imágenes. Vuelve a intentarlo.';
            error.hidden = false;
        } finally {
            if (solicitud === consulta) {
                solicitud = null;
                galeria.removeAttribute('aria-busy');
                if (agregar?.isConnected) agregar.disabled = false;
            }
        }
    }

    document.addEventListener('click', (evento) => {
        const enlace = evento.target.closest('[data-abrir-galeria]');
        if (!enlace || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;

        evento.preventDefault();
        const tratamiento = new URL(enlace.href).searchParams.get('tratamiento') ?? '';
        if (!contenido.querySelector('[data-imagen-clinica]') || tratamiento !== tratamientoActual || solicitud) cargar(tratamiento);
        window.bootstrap.Tab.getOrCreateInstance(pestaña).show();
    });

    const visor = document.getElementById('vistaImagenClinica');
    const imagenVisor = visor.querySelector('img');
    const estadoVisor = visor.querySelector('[data-estado-vista]');

    visor.addEventListener('hidden.bs.modal', () => {
        imagenVisor.removeAttribute('src');
        imagenVisor.hidden = true;
    });
    imagenVisor.addEventListener('load', () => {
        estadoVisor.hidden = true;
        imagenVisor.hidden = false;
    });
    imagenVisor.addEventListener('error', () => {
        if (!imagenVisor.hasAttribute('src')) return;
        estadoVisor.textContent = 'No pudimos abrir esta imagen.';
        estadoVisor.hidden = false;
        imagenVisor.hidden = true;
    });

    contenido.addEventListener('click', (evento) => {
        const enlace = evento.target.closest('[data-ver-imagen]');
        if (!enlace || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;

        evento.preventDefault();
        visor.querySelector('.modal-title').textContent = enlace.dataset.verImagen;
        imagenVisor.alt = enlace.dataset.verImagen;
        estadoVisor.textContent = 'Cargando imagen…';
        estadoVisor.hidden = false;
        imagenVisor.src = enlace.href;
        window.bootstrap.Modal.getOrCreateInstance(visor).show(enlace);
        visor.addEventListener('hidden.bs.modal', () => enlace.focus({ preventScroll: true }), { once: true });
    });

    pestaña.addEventListener('shown.bs.tab', () => {
        if (!solicitud && !contenido.querySelector('[data-imagen-clinica]')) cargar('');
    });

    configurarGaleria();
}

function configurarCarga(form, alGuardar) {
    const archivo = form.querySelector('[data-archivo-clinico]');
    const estado = form.querySelector('[data-estado-imagen]');
    const error = form.querySelector('[data-error-imagen]');
    const boton = form.querySelector('button[type="submit"]');
    const destino = form.elements.destino;
    const tipo = form.elements.tipo;
    const etapa = form.elements.etapa;
    const mb = 1024 * 1024;
    const maximoOrigen = Number(form.dataset.maximoOrigen) * mb;
    const umbral = Number(form.dataset.umbral) * mb;
    const maximoVista = Number(form.dataset.maximoVista) * mb;
    const limitePhp = Number(form.dataset.limitePhp);

    function actualizarDestino() {
        const esRadiografia = tipo.value === 'radiografia';
        const estudio = destino.querySelector('[data-solo-radiografia]');
        estudio.disabled = estudio.hidden = !esRadiografia;
        if (!esRadiografia && destino.value === 'estudio') {
            destino.value = '';
            window.jQuery?.(destino).trigger('change.select2');
        }

        const esDiente = destino.value === 'diente';
        const comparar = !esRadiografia && destino.selectedOptions[0]?.dataset.comparacion === 'si';
        const clasificarRadiografia = esRadiografia && Boolean(destino.value) && !esDiente;

        form.querySelector('[data-campo-etapa]').hidden = !comparar;
        etapa.disabled = !comparar;
        if (!comparar) etapa.value = '';

        const diente = form.elements.diente;
        form.querySelector('[data-campo-diente]').hidden = !esDiente;
        diente.disabled = !esDiente;
        diente.required = esDiente;
        if (!esDiente) diente.value = '';

        const tipoRadiografia = form.elements.tipo_radiografia;
        form.querySelector('[data-campo-radiografia]').hidden = !clasificarRadiografia;
        tipoRadiografia.disabled = !clasificarRadiografia;
        tipoRadiografia.required = clasificarRadiografia;
        if (!clasificarRadiografia) tipoRadiografia.value = '';
    }

    destino.addEventListener('change', actualizarDestino);
    destino.addEventListener('seleccion-clinica', actualizarDestino);
    tipo.addEventListener('change', actualizarDestino);
    actualizarDestino();

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (boton.disabled || !archivo.files.length) return;
        const original = archivo.files[0];
        error.hidden = true;

        if (original.size > maximoOrigen || !/\.(jpe?g|png|webp)$/i.test(original.name)) {
            error.textContent = 'Selecciona un JPG, PNG o WebP de 100 MB o menos.';
            error.hidden = false;
            archivo.focus();
            return;
        }

        estado.textContent = 'Preparando imagen…';
        boton.disabled = true;

        try {
            const optimizada = original.size > umbral;
            const imagen = await createImageBitmap(original, { imageOrientation: 'from-image' });
            let principal, miniatura;
            try {
                principal = optimizada ? await codificar(imagen, 2400, maximoVista) : original;
                miniatura = await codificar(imagen, 430, 120 * 1024);
            } finally {
                imagen.close();
            }

            if (archivo.files[0] !== original || !form.reportValidity()) {
                estado.textContent = 'Revisa la selección y vuelve a guardar.';
                return;
            }

            const datos = new FormData(form);
            datos.set('optimizada', optimizada ? '1' : '0');
            datos.set('miniatura', miniatura, 'miniatura.jpg');

            if (principal.size > limitePhp) {
                const tamañoParte = Math.min(limitePhp, 2 * mb);
                if (tamañoParte < 1 || principal.size > tamañoParte * 3) {
                    throw new Error('El servidor tiene un límite de carga inferior al tamaño del archivo.');
                }
                for (let inicio = 0; inicio < principal.size; inicio += tamañoParte) {
                    datos.append('partes[]', principal.slice(inicio, inicio + tamañoParte), 'parte.bin');
                }
            } else {
                datos.set('archivo', principal, optimizada ? 'imagen.jpg' : original.name);
            }

            estado.textContent = 'Guardando imagen…';
            const respuesta = await fetch(form.action, { method: 'POST', body: datos, headers: { Accept: 'application/json' } });
            const resultado = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok) {
                throw new Error(Object.values(resultado.errors ?? {}).flat()[0] || resultado.message || 'No pudimos guardar la imagen.');
            }

            const dialogo = form.closest('.modal');
            if (dialogo.classList.contains('show')) {
                const cerrado = new Promise((resolve) => dialogo.addEventListener('hidden.bs.modal', resolve, { once: true }));
                window.bootstrap.Modal.getOrCreateInstance(dialogo).hide();
                await cerrado;
            }
            await alGuardar(resultado);
        } catch (fallo) {
            error.textContent = fallo instanceof DOMException ? 'El navegador no pudo leer esta imagen.' : fallo.message;
            error.hidden = false;
        } finally {
            boton.disabled = false;
            estado.textContent = '';
        }
    });
}

async function codificar(imagen, ladoMaximo, maximo) {
    const lienzo = document.createElement('canvas');
    const contexto = lienzo.getContext('2d', { alpha: false });
    for (const factor of [1, 0.8, 0.6, 0.45]) {
        const escala = Math.min(1, (ladoMaximo * factor) / Math.max(imagen.width, imagen.height));
        lienzo.width = Math.max(1, Math.round(imagen.width * escala));
        lienzo.height = Math.max(1, Math.round(imagen.height * escala));
        contexto.fillStyle = '#fff';
        contexto.fillRect(0, 0, lienzo.width, lienzo.height);
        contexto.drawImage(imagen, 0, 0, lienzo.width, lienzo.height);

        for (const calidad of [0.92, 0.84, 0.72]) {
            const blob = await new Promise((resolve) => lienzo.toBlob(resolve, 'image/jpeg', calidad));
            if (blob && blob.size <= maximo) return blob;
        }
    }
    throw new Error('No se pudo optimizar la imagen al tamaño permitido.');
}
