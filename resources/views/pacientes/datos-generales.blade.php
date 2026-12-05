@php
    $sexo = match ($paciente->sexo) {
        'M' => 'Masculino',
        'F' => 'Femenino',
        default => $paciente->sexo ?: '—',
    };
@endphp

<section class="record-panel" aria-labelledby="paciente-datos">
    <h2 id="paciente-datos"><i class="bi bi-person-vcard" aria-hidden="true"></i> Datos generales y contacto</h2>
    <dl class="record-facts">
        <div>
            <dt>Teléfono</dt>
            <dd>
                @if ($paciente->telefono)
                    <a href="tel:{{ $paciente->telefono }}">{{ $paciente->telefono }}</a>
                @else
                    —
                @endif
            </dd>
        </div>
        <div>
            <dt>Correo</dt>
            <dd>
                @if ($paciente->email)
                    <a href="mailto:{{ $paciente->email }}">{{ $paciente->email }}</a>
                @else
                    —
                @endif
            </dd>
        </div>
        <div>
            <dt>Fecha de nacimiento</dt>
            <dd>
                {{ $paciente->fecha_nacimiento
                    ? \Carbon\Carbon::parse($paciente->fecha_nacimiento)->format('d/m/Y')
                    : '—' }}
            </dd>
        </div>
        <div>
            <dt>Sexo</dt>
            <dd>{{ $sexo }}</dd>
        </div>
        <div>
            <dt>Tipo de sangre</dt>
            <dd>{{ $paciente->tipo_sangre ?: '—' }}</dd>
        </div>
    </dl>
</section>
