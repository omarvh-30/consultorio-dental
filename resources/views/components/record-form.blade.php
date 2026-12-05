@props(['title', 'icon', 'backUrl', 'backLabel', 'action', 'submitLabel', 'method' => 'POST', 'subtitle' => null, 'stickyActions' => false])

<div class="container record-detail py-4">
    <a href="{{ $backUrl }}" class="record-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ $backLabel }}
    </a>

    <form method="POST" action="{{ $action }}" {{ $attributes->class('record-form') }}>
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <header class="{{ $stickyActions ? 'record-form__titulo--flotante' : 'record-hero' }}">
            <div class="record-identity">
                <span class="record-avatar record-avatar--large" aria-hidden="true">
                    <i class="bi {{ $icon }}"></i>
                </span>
                <div>
                    <h1 @class(['h3 mb-0' => $stickyActions])>{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="record-identity__caption">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>
            @if ($stickyActions)
                <x-record-form-actions :back-url="$backUrl" :submit-label="$submitLabel" />
            @endif
        </header>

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

        @unless ($stickyActions)
            <x-record-form-actions :back-url="$backUrl" :submit-label="$submitLabel" />
        @endunless
    </form>
</div>
