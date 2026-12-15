import './bootstrap';
import './guardado-clinico';
import './odontograma.js';
import './date-picker';
import './live-search';
import './imagenes-clinicas';
import { createSignaturePad } from './signature-pad';

import Alpine from 'alpinejs';
import * as bootstrap from 'bootstrap';
import SignaturePad from 'signature_pad';

window.Alpine = Alpine;
window.bootstrap = bootstrap;
window.SignaturePad = SignaturePad;
window.createSignaturePad = createSignaturePad;

const menuMovil = document.getElementById('app-mobile-menu');
const botonMenu = document.querySelector('[aria-controls="app-mobile-menu"]');
if (menuMovil && botonMenu) {
    menuMovil.addEventListener('shown.bs.offcanvas', () => botonMenu.setAttribute('aria-expanded', 'true'));
    menuMovil.addEventListener('hidden.bs.offcanvas', () => botonMenu.setAttribute('aria-expanded', 'false'));
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) bootstrap.Offcanvas.getInstance(menuMovil)?.hide();
    });
}

Alpine.start();

