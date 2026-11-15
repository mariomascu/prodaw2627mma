@extends('layouts.yoguifit')
@section('title', __('Política de privacidad') . ' — YoguiFit')
@section('content')
<div class="page-banner">
    <h1>{{ __('Política de privacidad') }}</h1>
</div>
<div class="texto-largo">
    {{-- El texto está en resources/views/info/textos/<idioma>/politica_privacidad.blade.php --}}
    @includeFirst(['info.textos.' . app()->getLocale() . '.politica_privacidad', 'info.textos.es.politica_privacidad'])
    @if(app()->getLocale() !== 'es')
        <p class="nota-traduccion">{{ __('Traducción orientativa: en caso de duda prevalece la versión en español.') }}</p>
    @endif
</div>
@endsection
