const sesion = document.querySelector('meta[name="sesion-estado"]');

function errorSesion() {
    return Object.assign(new Error('La sesión ya no está disponible. Inicia sesión en otra pestaña y vuelve a pulsar Guardar.'), {
        iniciarSesion: true,
    });
}

async function consultar(url, opciones = {}) {
    if (!navigator.onLine) {
        throw new Error('Sin conexión. Tus datos siguen en el formulario. Vuelve a guardar cuando regrese la señal.');
    }

    const control = new AbortController();
    const espera = setTimeout(() => control.abort(), 45000);
    try {
        return await fetch(url, {
            credentials: 'same-origin',
            redirect: 'error',
            ...opciones,
            signal: control.signal,
        });
    } catch (error) {
        if (error.name === 'AbortError') {
            throw new Error('El servidor tardó demasiado. Tus datos siguen aquí. Comprueba en otra pestaña si se guardaron antes de reintentar.');
        }
        throw new Error('Se interrumpió la conexión. Tus datos siguen aquí. Comprueba en otra pestaña si se guardaron antes de reintentar.');
    } finally {
        clearTimeout(espera);
    }
}

export async function guardarFormulario(url, datos, { formulario = false, metodo = 'POST' } = {}) {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (formulario) headers['X-Formulario-Clinico'] = '1';
    if (sesion) headers['X-Formulario-Usuario'] = sesion.dataset.usuario;

    // Un 419 rechaza la operación antes del controlador. Los demás fallos no se reenvían automáticamente.
    let respuesta = await consultar(url, { method: metodo, headers, body: datos });
    if (respuesta.status === 419 && sesion) {
        const estado = await consultar(sesion.content, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
        });
        if (estado.status === 401) throw errorSesion();
        if (estado.status === 503) throw new Error('La base de datos está temporalmente fuera de servicio. Tus datos siguen en el formulario. Espera unos segundos y vuelve a intentar.');
        if (!estado.ok) throw new Error('No pudimos verificar la sesión. Tus datos siguen en el formulario.');
        const { csrf, usuario } = await estado.json();
        if (String(usuario) !== sesion.dataset.usuario) throw errorSesion();
        datos.set('_token', csrf);
        document.querySelector('meta[name="csrf-token"]').content = csrf;
        for (const input of document.querySelectorAll('form input[name="_token"]')) input.value = csrf;
        respuesta = await consultar(url, { method: metodo, headers, body: datos });
    }

    if ([401, 419].includes(respuesta.status)) throw errorSesion();
    const resultado = await respuesta.json().catch(() => ({}));
    if (respuesta.status === 503 && resultado.codigo === 'mysql_no_disponible') {
        throw new Error('Se interrumpió la conexión con la base de datos. Tus datos siguen aquí. Cuando vuelva la conexión, comprueba si se guardaron antes de reintentar.');
    }
    if (respuesta.status >= 500) {
        throw new Error('No pudimos confirmar el guardado. Tus datos siguen aquí. Comprueba en otra pestaña si se guardaron antes de reintentar.');
    }
    if (!respuesta.ok) {
        throw new Error(Object.values(resultado.errors ?? {}).flat().join(' ') || resultado.message || 'No pudimos guardar los datos.');
    }
    return resultado;
}

export function mostrarErrorGuardado(elemento, error) {
    elemento.textContent = error.message;
    elemento.hidden = false;
    if (!error.iniciarSesion || !sesion) return;

    const enlace = document.createElement('a');
    enlace.href = sesion.dataset.login;
    enlace.target = '_blank';
    enlace.rel = 'noopener noreferrer';
    enlace.className = 'alert-link ms-2';
    enlace.textContent = 'Abrir inicio de sesión';
    elemento.append(enlace);
}

if (sesion) {
    const activos = new Map();

    window.addEventListener('pageshow', (evento) => {
        if (!evento.persisted) return;
        for (const guardado of activos.values()) {
            guardado.alVolver?.();
        }
    });

    document.addEventListener('submit', async (evento) => {
        const form = evento.target;
        const boton = evento.submitter;
        const metodo = boton?.getAttribute('formmethod') || form.method;
        const url = new URL(boton?.getAttribute('formaction') || form.action, location.href);
        const destino = boton?.getAttribute('formtarget') || form.target;
        if (evento.defaultPrevented || !['post', 'put', 'patch', 'delete'].includes(metodo.toLowerCase())
            || url.origin !== location.origin || destino && destino !== '_self' || !form.elements._token) return;

        evento.preventDefault();
        if (activos.has(form)) return;

        const datos = new FormData(form);
        if (boton?.name) datos.append(boton.name, boton.value);

        const modal = document.querySelector('.modal.show');
        const zona = modal?.querySelector('.modal-body') ?? form;
        let aviso = zona.querySelector('[data-aviso-guardado]');
        if (!aviso) {
            aviso = document.createElement('div');
            aviso.dataset.avisoGuardado = '';
            aviso.setAttribute('role', 'status');
            zona.prepend(aviso);
        }
        aviso.className = 'alert alert-info mb-3';
        aviso.textContent = 'Guardando…';
        aviso.hidden = false;

        const mantenerModal = (event) => event.preventDefault();
        modal?.addEventListener('hide.bs.modal', mantenerModal);
        const restaurar = () => {
            modal?.removeEventListener('hide.bs.modal', mantenerModal);
            if (boton) boton.disabled = false;
            aviso.hidden = true;
        };
        const guardado = {};
        activos.set(form, guardado);
        if (boton) boton.disabled = true;

        try {
            const resultado = await guardarFormulario(url, datos, { formulario: true, metodo: metodo.toUpperCase() });
            if (!resultado.redireccion || new URL(resultado.redireccion, location.href).origin !== location.origin) {
                throw new Error('No pudimos confirmar el guardado. Tus datos siguen aquí.');
            }
            guardado.alVolver = () => {
                modal?.removeEventListener('hide.bs.modal', mantenerModal);
                aviso.textContent = 'Este formulario ya se guardó.';
                const enlace = document.createElement('a');
                enlace.href = resultado.redireccion;
                enlace.className = 'alert-link ms-2';
                enlace.textContent = 'Abrir la vista actualizada';
                aviso.append(enlace);
            };
            aviso.textContent = 'Guardado. Actualizando…';
            location.assign(resultado.redireccion);
        } catch (error) {
            activos.delete(form);
            restaurar();
            aviso.className = 'alert alert-warning mb-3';
            mostrarErrorGuardado(aviso, error);
            aviso.tabIndex = -1;
            aviso.focus();
        }
    });
}
