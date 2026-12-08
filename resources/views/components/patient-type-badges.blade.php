@props(['patient'])

<div class="record-pills">
    @if ($patient->es_ortodoncia)
        <span class="record-pill record-pill--primary d-inline-flex align-items-center">
            <x-ortodoncia-icon /> Ortodoncia
        </span>
    @endif
    @if ($patient->es_protesis)
        <span class="record-pill record-pill--warning">
            <i class="fa-solid fa-teeth-open" aria-hidden="true"></i> Prótesis
        </span>
    @endif
    @if ($patient->es_guardas)
        <span class="record-pill record-pill--guarda d-inline-flex align-items-center"><x-guarda-icon /> Aparatos ortopédicos</span>
    @endif
    @if (!$patient->es_ortodoncia && !$patient->es_protesis && !$patient->es_guardas)
        <span class="record-pill">Consulta general</span>
    @endif
</div>
