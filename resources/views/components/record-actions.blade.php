@props(['label'])

<div class="record-actions">
    {{ $primary ?? '' }}

    <div class="dropdown">
        <button type="button" class="btn btn-sm btn-outline-secondary record-actions__trigger"
                data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ $label }}">
            <i class="bi bi-three-dots" aria-hidden="true"></i>
            <span>Más</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-label="{{ $label }}">
            {{ $slot }}
        </ul>
    </div>
</div>
