<table style="border:none; width:100%;">
<tr>
<td style="border:none; width:20%; text-align:center;">
    <img src="{{ public_path('images/logo.png') }}"
         style="max-width:90px; max-height:90px; object-fit:contain;">
</td>

<td style="border:none; text-align:center; width:60%;">
    <h2 style="color:#0d6efd;">ORTHO CARE</h2>
    <p>
        Licenciado en Odontología – Cédula: <strong>8299663</strong><br>
        Especialidad en Ortodoncia y Ortopedia Maxilar – Cédula: <strong>12383864</strong><br>
        Tel: <strong>5510090611</strong>
    </p>
</td>

<td style="border:none; width:20%; text-align:right;">
    <strong>Fecha:</strong><br>
    {{ $fecha->format($formatoFecha) }}
</td>
</tr>
</table>
