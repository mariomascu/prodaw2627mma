{{-- Formulario para que la administradora edite los datos de un cliente --}}
@extends('layouts.yoguifit')
@section('title', __('Editar cliente') . ' — YoguiFit')

@push('styles')
<style>
    .rejilla-campos { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr)); gap: 0 1rem; }
    .campo input[type=email] {
        width: 100%; padding: .65rem .9rem; border: 2px solid var(--selected-bg); border-radius: 10px;
        font-family: 'Geologica', sans-serif; font-size: .92rem; color: #333; background: #fff; outline: none;
    }
</style>
@endpush

@section('content')
@include('admin._menu')

<div class="container admin-wrap" style="max-width:760px">
    <div class="admin-titulo">
        <h2>{{ __('Editar cliente') }}</h2>
        <a href="{{ route('admin.clientes.show', $cliente) }}" class="btn-outline-yf btn-peq"><i class="bi bi-arrow-left"></i> {{ __('Volver') }}</a>
    </div>

    @if($errors->any())
        <div class="alert alert-error"><i class="bi bi-exclamation-circle"></i> {{ __('Revisa los campos marcados.') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.clientes.update', $cliente) }}" class="caja">
        @csrf
        @method('PUT')

        <h3><i class="bi bi-person-vcard"></i> {{ __('Datos del cliente') }}</h3>

        <div class="campo">
            <label for="name">{{ __('Nombre') }}</label>
            <input type="text" id="name" name="name" value="{{ old('name', $cliente->name) }}" required maxlength="255">
            @error('name') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="rejilla-campos">
            <div class="campo">
                <label for="email">{{ __('Correo electrónico') }}</label>
                <input type="email" id="email" name="email" value="{{ old('email', $cliente->email) }}" required maxlength="255">
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="campo">
                <label for="telefono">{{ __('Teléfono') }}</label>
                <input type="text" id="telefono" name="telefono" value="{{ old('telefono', $cliente->telefono) }}" maxlength="30">
                @error('telefono') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="rejilla-campos">
            @foreach([
                'sexo' => [__('Sexo'), \App\Models\User::SEXOS],
                'objetivo' => [__('Objetivo'), \App\Models\User::OBJETIVOS],
                'frecuencia' => [__('Frecuencia'), \App\Models\User::FRECUENCIAS],
            ] as $campo => [$etiqueta, $opciones])
                <div class="campo">
                    <label for="{{ $campo }}">{{ $etiqueta }}</label>
                    <select id="{{ $campo }}" name="{{ $campo }}">
                        <option value="">{{ __('Sin responder') }}</option>
                        @foreach($opciones as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(old($campo, $cliente->$campo) === $clave)>{{ __($nombre) }}</option>
                        @endforeach
                    </select>
                    @error($campo) <div class="error">{{ $message }}</div> @enderror
                </div>
            @endforeach
            <div class="campo">
                <label for="idioma">{{ __('Idioma') }}</label>
                <select id="idioma" name="idioma">
                    <option value="">{{ __('Sin indicar') }}</option>
                    @foreach(\App\Models\Ajuste::IDIOMAS as $codigo => $nombre)
                        <option value="{{ $codigo }}" @selected(old('idioma', $cliente->idioma) === $codigo)>{{ $nombre }}</option>
                    @endforeach
                </select>
                <div class="ayuda">{{ __('Es el idioma de los correos que recibe.') }}</div>
                @error('idioma') <div class="error">{{ $message }}</div> @enderror
            </div>
        </div>

        <p class="ayuda" style="font-size:.78rem;color:#888;margin-bottom:1.1rem">{{ __('Si falta alguna respuesta, el cliente volverá a ver el cuestionario antes de reservar.') }}</p>

        <button type="submit" class="btn-salmon"><i class="bi bi-check-lg"></i> {{ __('Guardar cambios') }}</button>
    </form>
</div>
@endsection
