import './bootstrap';
import './guardado-clinico';
import './odontograma.js';
import './date-picker';
import './live-search';
import './imagenes-clinicas';
import { createSignaturePad } from './signature-pad';

import Alpine from 'alpinejs';

window.Alpine = Alpine;
window.createSignaturePad = createSignaturePad;

Alpine.start();

