@extends('secret-santa.layout')

@section('title', 'Seu token · Amigo Secreto')

@push('scripts')
    <script src="{{ asset('secret-santa.js') }}" defer></script>
@endpush

@section('content')
    <section class="panel form-panel">
        <a class="back-link" href="{{ route('home') }}"><span aria-hidden="true">←</span> Início</a>
        <h1>Inscrição confirmada!</h1>
        <p>Salve este token de quatro dígitos para consultar o sorteio. Ele aparece somente nesta tela.</p>
        <div class="token-box">
            <label for="issued-token">Seu token pessoal</label>
            <input id="issued-token" type="text" value="{{ $token }}" readonly spellcheck="false">
            <button type="button" class="button button-secondary" id="copy-token" hidden>Copiar token</button>
            <p id="copy-status" class="copy-status" aria-live="polite"></p>
        </div>
        <p class="hint">Guarde o código com você. Quem tiver esse token pode ver seu resultado.</p>
        <a class="text-link" href="{{ route('participants.consult') }}">Ir para a consulta <span aria-hidden="true">→</span></a>
    </section>
@endsection
