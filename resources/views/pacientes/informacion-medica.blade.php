@php
    $antecedentes = [
        'Alergias' => $paciente->alergias,
        'Tratamiento médico o medicamentos' => $paciente->tratamiento_medico,
        'Antecedentes heredofamiliares' => $paciente->antecedentes_heredofamiliares,
        'Antecedentes patológicos' => $paciente->antecedentes_patologicos,
        'Antecedentes no patológicos' => $paciente->antecedentes_no_patologicos,
        'Enfermedades relevantes' => $paciente->enfermedades,
        'Traumatismos' => $paciente->traumatismos,
        'Transfusiones o cirugías' => $paciente->transfusiones_cirugias,
    ];
@endphp

<section class="record-panel record-panel--wide" aria-labelledby="paciente-informacion-medica">
    <h2 id="paciente-informacion-medica"><i class="bi bi-heart-pulse" aria-hidden="true"></i> Información médica</h2>
    <dl class="record-facts record-facts--notes">
        @foreach ($antecedentes as $etiqueta => $valor)
            <div>
                <dt>{{ $etiqueta }}</dt>
                <dd>{{ $valor ?: '—' }}</dd>
            </div>
        @endforeach
    </dl>
</section>
