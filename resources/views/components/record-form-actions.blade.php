@props(['backUrl', 'submitLabel'])

<div class="record-form__actions">
    <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Cancelar</a>
    <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $submitLabel }}
    </button>
</div>
