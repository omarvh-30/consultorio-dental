<?php

namespace App\Http\Controllers;

use App\Models\Paciente;
use App\Models\ResumenClinico;
use App\Rules\FirmaPng;
use App\Support\PdfClinico;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\HeaderUtils;

class ResumenClinicoController extends Controller
{
    public function general(): View
    {
        $resumenes = ResumenClinico::query()
            ->with('paciente:id,nombre,grupo_paciente_id', 'paciente.grupo:id,nombre')
            ->latest('emitido_en')->latest('id')
            ->paginate(15, ResumenClinico::COLUMNAS_LISTADO);

        return view('resumenes-clinicos.general', compact('resumenes'));
    }

    public function seleccionar(Request $request): View|string
    {
        $busqueda = $request->string('q')->trim()->substr(0, 120)->toString();
        $pacientes = Paciente::query()
            ->when($busqueda !== '', fn ($query) => $query->whereLike('nombre', "%{$busqueda}%"))
            ->with('grupo:id,nombre')->orderBy('nombre')->orderBy('id')
            ->paginate(20, ['id', 'nombre', 'grupo_paciente_id'])
            ->appends($busqueda === '' ? [] : ['q' => $busqueda]);

        $vista = view('resumenes-clinicos.seleccionar-paciente', compact('busqueda', 'pacientes'));

        return $request->boolean('_listado') ? $vista->fragments() : $vista;
    }

    public function index(Paciente $paciente): View
    {
        $resumenes = $paciente->resumenesClinicos()->latest('emitido_en')->latest('id')
            ->paginate(15, ResumenClinico::COLUMNAS_LISTADO);

        return view('resumenes-clinicos.paciente', compact('paciente', 'resumenes'));
    }

    public function create(Request $request, Paciente $paciente): View
    {
        return $this->formulario($request, $paciente);
    }

    public function copiar(Request $request, Paciente $paciente, int $resumen): View
    {
        $original = $paciente->resumenesClinicos()->findOrFail($resumen, ['id', 'destinatario', 'resumen']);

        return $this->formulario($request, $paciente, $original);
    }

    public function vistaPrevia(Request $request, Paciente $paciente): Response
    {
        $datos = $request->validate($this->reglasDelOficio());
        $pdf = $this->renderizar($paciente, $datos, $request->user()->name, now());

        return $this->respuestaPdf($pdf, 'vista-previa-resumen-clinico.pdf');
    }

    public function store(Request $request, Paciente $paciente): RedirectResponse
    {
        $datos = $request->validate($this->reglasDelOficio() + [
            'solicitud' => ['required', 'uuid'],
            'firma_base64' => ['required', 'string', 'max:350000', new FirmaPng],
        ], ['firma_base64.required' => 'La firma del odontólogo es obligatoria.']);

        $usuario = $request->user();
        $identidad = ['solicitud' => $datos['solicitud'], 'usuario_id' => $usuario->id];
        $documentos = $paciente->resumenesClinicos();

        if (! $documentos->where($identidad)->exists()) {
            $fecha = now();
            $pdf = $this->renderizar($paciente, $datos, $usuario->name, $fecha);
            $paciente->resumenesClinicos()->createOrFirst($identidad, [
                'destinatario' => $datos['destinatario'] ?? 'A quien corresponda',
                'resumen' => $datos['resumen'],
                'odontologo' => $usuario->name,
                'emitido_en' => $fecha,
                'pdf_base64' => base64_encode($pdf),
            ]);
        }

        $regreso = $this->desdeMenu($request)
            ? to_route('resumenes-clinicos.index')
            : to_route('pacientes.resumenes.index', $paciente);

        return $regreso->with('success', 'Resumen firmado y guardado.');
    }

    public function pdf(Request $request, Paciente $paciente, int $resumen): Response
    {
        $documento = $paciente->resumenesClinicos()->findOrFail($resumen, ['id', 'pdf_base64']);
        $pdf = base64_decode($documento->pdf_base64, strict: true);
        abort_if($pdf === false, 500);

        return $this->respuestaPdf($pdf, "resumen-clinico-{$documento->id}.pdf", $request->boolean('descargar'));
    }

    private function formulario(Request $request, Paciente $paciente, ?ResumenClinico $original = null): View
    {
        return view('resumenes-clinicos.formulario', [
            'paciente' => $paciente,
            'original' => $original,
            'solicitud' => (string) Str::uuid(),
            'desdeMenu' => $this->desdeMenu($request),
        ]);
    }

    private function desdeMenu(Request $request): bool
    {
        return $request->input('origen') === 'menu';
    }

    private function reglasDelOficio(): array
    {
        return [
            'destinatario' => ['nullable', 'string', 'max:180'],
            'resumen' => ['required', 'string', 'max:20000'],
        ];
    }

    private function renderizar(Paciente $paciente, array $datos, string $odontologo, DateTimeInterface $fecha): string
    {
        $pdf = PdfClinico::cargar('resumen-clinico', [
            'paciente' => $paciente,
            'destinatario' => $datos['destinatario'] ?? 'A quien corresponda',
            'resumen' => $datos['resumen'],
            'firma' => $datos['firma_base64'] ?? null,
            'odontologo' => $odontologo,
            'fecha' => $fecha,
        ]);

        return $pdf->output();
    }

    private function respuestaPdf(string $pdf, string $nombre, bool $descargar = false): Response
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition($descargar ? 'attachment' : 'inline', $nombre),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
