<a data-abrir-galeria class="btn btn-outline-secondary btn-sm"
   href="{{ route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'imagenes', 'tratamiento' => $claveImagen . ':' . $registroImagen->id, 'cita' => $citaConsulta?->id]) }}">
    <i class="bi bi-images me-1" aria-hidden="true"></i> Imágenes
</a>
