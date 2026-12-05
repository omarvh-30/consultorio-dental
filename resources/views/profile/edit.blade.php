@extends('layouts.app')

@section('content')
<div class="container record-detail py-4">
    <a href="{{ route('dashboard') }}" class="record-back">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al panel
    </a>

    <header class="record-hero">
        <div class="record-identity">
            <x-record-avatar :name="$user->name" class="record-avatar--large" />
            <div>
                <h1>Perfil de usuario</h1>
                <p class="record-identity__caption text-break">{{ $user->name }}</p>
            </div>
        </div>
    </header>

    <div class="record-detail__layout">
        <section class="record-panel record-panel--wide" aria-labelledby="perfil-datos">
            <h2 id="perfil-datos"><i class="bi bi-person-vcard" aria-hidden="true"></i> Datos generales</h2>

            <form method="POST" action="{{ route('profile.update') }}" class="record-form record-panel__body">
                @csrf
                @method('PATCH')

                @if (session('status') === 'profile-updated')
                    <p class="alert alert-success" role="status">Perfil actualizado correctamente.</p>
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="perfil-nombre" class="form-label">Nombre</label>
                        <input id="perfil-nombre" type="text" name="name" autocomplete="name"
                               @class(['form-control', 'is-invalid' => $errors->has('name')])
                               value="{{ old('name', $user->name) }}" maxlength="255" required
                               @error('name') aria-invalid="true" aria-describedby="perfil-nombre-error" @enderror>
                        @error('name')
                            <p id="perfil-nombre-error" class="invalid-feedback mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="perfil-correo" class="form-label">Correo electrónico</label>
                        <input id="perfil-correo" type="email" name="email" autocomplete="email"
                               @class(['form-control', 'is-invalid' => $errors->has('email')])
                               value="{{ old('email', $user->email) }}" maxlength="255" required
                               @error('email') aria-invalid="true" aria-describedby="perfil-correo-error" @enderror>
                        @error('email')
                            <p id="perfil-correo-error" class="invalid-feedback mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="record-form__actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Guardar cambios
                    </button>
                </div>
            </form>
        </section>

        <section class="record-panel record-panel--wide" aria-labelledby="perfil-seguridad">
            <h2 id="perfil-seguridad"><i class="bi bi-shield-lock" aria-hidden="true"></i> Seguridad de la cuenta</h2>

            <form method="POST" action="{{ route('profile.password.update') }}" class="record-form record-panel__body">
                @csrf
                @method('PATCH')

                @if (session('status') === 'password-updated')
                    <p class="alert alert-success" role="status">Contraseña actualizada correctamente.</p>
                @endif

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="perfil-clave-actual" class="form-label">Contraseña actual</label>
                        <input id="perfil-clave-actual" type="password" name="current_password" autocomplete="current-password"
                               @class(['form-control', 'is-invalid' => $errors->has('current_password')]) required
                               @error('current_password') aria-invalid="true" aria-describedby="perfil-clave-actual-error" @enderror>
                        @error('current_password')
                            <p id="perfil-clave-actual-error" class="invalid-feedback mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="perfil-clave-nueva" class="form-label">Nueva contraseña</label>
                        <input id="perfil-clave-nueva" type="password" name="password" autocomplete="new-password"
                               @class(['form-control', 'is-invalid' => $errors->has('password')]) minlength="8" required
                               aria-describedby="perfil-clave-requisitos{{ $errors->has('password') ? ' perfil-clave-nueva-error' : '' }}"
                               @error('password') aria-invalid="true" @enderror>
                        <p id="perfil-clave-requisitos" class="form-text mb-0">Mínimo 8 caracteres.</p>
                        @error('password')
                            <p id="perfil-clave-nueva-error" class="invalid-feedback mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="perfil-clave-confirmacion" class="form-label">Confirmar contraseña</label>
                        <input id="perfil-clave-confirmacion" type="password" name="password_confirmation"
                               autocomplete="new-password" class="form-control" required>
                    </div>
                </div>

                <div class="record-form__actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-key" aria-hidden="true"></i> Actualizar contraseña
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection
