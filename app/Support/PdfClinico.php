<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DocumentoPdf;
use Dompdf\Canvas;
use Dompdf\FontMetrics;

class PdfClinico
{
    public static function cargar(string $vista, array $datos = []): DocumentoPdf
    {
        $pdf = Pdf::loadView('pacientes.pdf.'.$vista, $datos)->setPaper('letter', 'portrait');
        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->page_script(function (int $pagina, int $total, Canvas $canvas, FontMetrics $fuentes) {
            $texto = "Página {$pagina} de {$total}";
            $fuente = $fuentes->getFont('DejaVu Sans');
            $ancho = $fuentes->getTextWidth($texto, $fuente, 8);
            $canvas->text(($canvas->get_width() - $ancho) / 2, $canvas->get_height() - 44, $texto, $fuente, 8, [0.34, 0.39, 0.46]);
        });

        return $pdf;
    }
}
