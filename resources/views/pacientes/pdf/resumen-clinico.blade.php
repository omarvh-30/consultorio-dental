@extends('pacientes.pdf.formato-clinico', ['tituloPdf' => 'RESUMEN CLÍNICO', 'vistaPreviaPdf' => !$firma])

@section('estilos')
        .identificacion { border-bottom: 1px solid #ced4da; padding: 0 0 9px; }
        .identificacion p { margin: 5px 0; overflow-wrap: break-word; }
        .texto { white-space: pre-wrap; overflow-wrap: break-word; line-height: 1.65; margin: 20px 0; }
        .firma { page-break-inside: avoid; text-align: center; padding: 14px 0 0; }
        .firma img { max-height: 85px; max-width: 230px; }
        .firma p { margin: 4px 0; }
        .firma hr { width: 230px; border: 0; border-top: 1px solid #9ca3af; margin: 5px auto; }
@endsection

@section('documento')
        <div class="identificacion">
            <p><strong>Dirigido a:</strong> {{ $destinatario }}</p>
            <p><strong>Paciente:</strong> {{ $paciente->nombre }}</p>
        </div>

        <div class="texto">{{ $resumen }}</div>

        <div class="firma">
            @if ($firma)
                <img src="{{ $firma }}" alt="Firma del odontólogo">
            @endif
            <hr>
            <p><strong>{{ $odontologo }}</strong></p>
            <p>Odontólogo</p>
        </div>
@endsection
