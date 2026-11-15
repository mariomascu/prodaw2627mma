@extends('layouts.yoguifit')
@section('title', __('Aviso legal') . ' — YoguiFit')
@section('content')
<div class="page-banner">
    <h1>{{ __('Aviso legal') }}</h1>
</div>
<div class="texto-largo">
    {{-- El texto está en resources/views/info/textos/<idioma>/aviso_legal.blade.php --}}
    @includeFirst(['info.textos.' . app()->getLocale() . '.aviso_legal', 'info.textos.es.aviso_legal'])
    @if(app()->getLocale() !== 'es')
        <p class="nota-traduccion">{{ __('Traducción orientativa: en caso de duda prevalece la versión en español.') }}</p>
    @endif
</div>
@endsection
