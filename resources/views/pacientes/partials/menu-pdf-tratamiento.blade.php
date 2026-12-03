<div class="dropdown">
    <button type="button" class="btn btn-danger btn-sm dropdown-toggle" data-bs-toggle="dropdown">
        <i class="fa-solid fa-file-pdf me-1"></i>
        {{ $etiquetaPdf }}
    </button>

    <ul class="dropdown-menu dropdown-menu-end shadow">
        <li>
            <a class="dropdown-item" target="_blank" rel="noopener" href="{{ $urlPdf }}?view=1">
                <i class="fa-solid fa-eye me-2 text-primary"></i>
                Ver documento
            </a>
        </li>
        <li>
            <a class="dropdown-item" href="{{ $urlPdf }}">
                <i class="fa-solid fa-download me-2 text-success"></i>
                Descargar
            </a>
        </li>
    </ul>
</div>
