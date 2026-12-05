@props(['title', 'icon', 'backUrl', 'backLabel', 'action', 'submitLabel', 'method' => 'POST', 'subtitle' => null])

<div class="container record-detail py-4">
    <a href="{{ $backUrl }}" class="record-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ $backLabel }}
    </a>

    <header class="record-hero">
        <div class="record-identity">
            <span class="record-avatar record-avatar--large" aria-hidden="true">
                <i class="bi {{ $icon }}"></i>
            </span>
            <div>
                <h1>{{ $title }}</h1>
                @if ($subtitle)
                    <p class="record-identity__caption">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
    </header>

    <form method="POST" action="{{ $action }}" {{ $attributes->class('record-form') }}>
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="record-detail__layout">
            {{ $slot }}
        </div>

        <div class="record-form__actions">
            <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg" aria-hidden="true"></i> {{ $submitLabel }}
            </button>
        </div>
    </form>
</div>
