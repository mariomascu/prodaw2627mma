@extends('layouts.yoguifit')
@section('title', __('Términos y condiciones') . ' — YoguiFit')
@section('content')
<div class="page-banner">
    <h1>{{ __('Términos y condiciones') }}</h1>
</div>
<div class="texto-largo">
    {{-- El texto está en resources/views/info/textos/<idioma>/terminos_condiciones.blade.php --}}
    @includeFirst(['info.textos.' . app()->getLocale() . '.terminos_condiciones', 'info.textos.es.terminos_condiciones'])
    @if(app()->getLocale() !== 'es')
        <p class="nota-traduccion">{{ __('Traducción orientativa: en caso de duda prevalece la versión en español.') }}</p>
    @endif
</div>
@endsection
