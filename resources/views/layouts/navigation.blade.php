@php
    $isResumenes = request()->routeIs('resumenes-clinicos.*')
        || (request()->routeIs('pacientes.resumenes.*') && request()->query('origen') === 'menu');
    $mobileLinks = [
        ['dashboard', 'bi-speedometer2', 'Dashboard', request()->routeIs('dashboard')],
        ['pacientes.index', 'bi-people', 'Pacientes', !$isResumenes && request()->routeIs('pacientes.*')],
        ['citas.calendario', 'bi-calendar-week', 'Agenda', request()->routeIs('citas.*', 'evolucion.*')],
        ['resumenes-clinicos.index', 'bi-file-earmark-medical', 'Resúmenes clínicos', $isResumenes],
    ];
@endphp
<nav class="app-navigation bg-white shadow-md border-b border-gray-200">
    <div class="max-w-7xl mx-auto px-6">
        <div class="flex justify-between h-16 items-center">

            {{-- IZQUIERDA --}}
            <div class="flex items-center gap-10">

                {{-- LOGO --}}
                <a href="{{ route('dashboard') }}" class="flex items-center">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-16 object-contain">
                </a>

                {{-- LINKS PRINCIPALES --}}
                <div class="d-none d-lg-flex items-center gap-4 xl:gap-8 font-semibold text-gray-700">
                    <a href="{{ route('dashboard') }}"
                       class="{{ request()->routeIs('dashboard') ? 'text-blue-600 border-b-2 border-blue-600' : 'hover:text-blue-500 transition' }}">
                        Dashboard
                    </a>

                    <a href="{{ route('pacientes.index') }}"
                       class="{{ !$isResumenes && request()->routeIs('pacientes.*') ? 'text-blue-600 border-b-2 border-blue-600' : 'hover:text-blue-500 transition' }}">
                        Pacientes
                    </a>

                    <a href="{{ route('citas.calendario') }}"
                       class="{{ request()->routeIs('citas.*', 'evolucion.*') ? 'text-blue-600 border-b-2 border-blue-600' : 'hover:text-blue-500 transition' }}">
                        Agenda
                    </a>

                    <a href="{{ route('resumenes-clinicos.index') }}"
                       class="text-nowrap {{ $isResumenes ? 'text-blue-600 border-b-2 border-blue-600' : 'hover:text-blue-500 transition' }}">
                        Resúmenes clínicos
                    </a>
                </div>
            </div>

            {{-- DERECHA: USUARIO + DROPDOWN --}}
            <div class="d-none d-lg-flex items-center gap-4 relative">

                {{-- NOMBRE --}}
                <div class="app-navigation__user flex flex-col text-right">
                    <span class="font-semibold text-gray-800 text-truncate" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</span>
                    <span class="text-gray-500 text-sm text-truncate" title="{{ Auth::user()->email }}">{{ Auth::user()->email }}</span>
                </div>

                {{-- DROPDOWN PREMIUM --}}
                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open"
                        aria-controls="app-account-menu" aria-expanded="false" :aria-expanded="open.toString()"
                        class="flex items-center gap-2 px-4 py-2 bg-blue-50 hover:bg-blue-100 rounded-md text-blue-700 font-medium transition">
                        <span>Cuenta</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    {{-- CONTENIDO DEL DROPDOWN --}}
                    <div id="app-account-menu" x-show="open" style="display: none;"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 transform scale-95"
                        x-transition:enter-end="opacity-100 transform scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 transform scale-100"
                        x-transition:leave-end="opacity-0 transform scale-95"
                        @click.outside="open = false"
                        class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-md shadow-lg z-50 py-2 text-sm text-gray-700">
                        <a href="{{ route('profile.edit') }}"
                        class="block px-4 py-2 hover:bg-blue-50 transition">Perfil</a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 hover:bg-red-50 text-red-600 transition">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <button type="button" class="app-menu-toggle d-lg-none"
                    data-bs-toggle="offcanvas" data-bs-target="#app-mobile-menu"
                    aria-controls="app-mobile-menu" aria-haspopup="dialog" aria-expanded="false">
                <i class="bi bi-list" aria-hidden="true"></i>
                Menú
            </button>
        </div>
    </div>
</nav>

<div id="app-mobile-menu" class="offcanvas-lg offcanvas-end d-lg-none app-mobile-menu"
     tabindex="-1" aria-labelledby="app-mobile-menu-title">
    <div class="offcanvas-header">
        <h2 id="app-mobile-menu-title" class="offcanvas-title">Menú</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                data-bs-target="#app-mobile-menu" aria-label="Cerrar menú"></button>
    </div>

    <div class="offcanvas-body">
        <nav class="app-mobile-menu__links" aria-label="Navegación principal">
            @foreach ($mobileLinks as [$route, $icon, $label, $active])
                <a href="{{ route($route) }}" class="app-mobile-menu__link"
                   @if ($active) aria-current="{{ request()->routeIs($route) ? 'page' : 'location' }}" @endif>
                    <i class="bi {{ $icon }} app-mobile-menu__icon" aria-hidden="true"></i>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <div class="app-mobile-menu__account">
            <div class="app-mobile-menu__user">
                <i class="bi bi-person-circle app-mobile-menu__icon" aria-hidden="true"></i>
                <div>
                    <p class="app-mobile-menu__name">{{ Auth::user()->name }}</p>
                    <p class="app-mobile-menu__email">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <div class="app-mobile-menu__links">
                <a href="{{ route('profile.edit') }}" class="app-mobile-menu__link"
                   @if (request()->routeIs('profile.edit')) aria-current="page" @endif>
                    <i class="bi bi-person app-mobile-menu__icon" aria-hidden="true"></i>
                    <span>Perfil</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="app-mobile-menu__link app-mobile-menu__logout">
                        <i class="bi bi-box-arrow-right app-mobile-menu__icon" aria-hidden="true"></i>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
