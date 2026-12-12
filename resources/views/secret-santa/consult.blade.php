@extends('secret-santa.layout')

@section('title', 'Meu sorteio · Amigo Secreto')

@section('content')
    <section class="panel form-panel">
        <a class="back-link" href="{{ route('home') }}"><span aria-hidden="true">←</span> Início</a>
        <h1>Meu sorteio</h1>
        @if ($locked ?? false)
            <p class="notice notice-error" role="alert">Muitas tentativas. Aguarde alguns minutos e tente novamente.</p>
            <a class="text-link" href="{{ route('participants.consult') }}">Voltar à consulta</a>
        @else
            <p>Digite os quatro dígitos do token que apareceu no fim da inscrição.</p>
            @unless ($hasDrawn)
                <p class="notice">O sorteio ainda está pendente. Você já pode conferir se seu token é válido.</p>
            @endunless
            @include('secret-santa.errors')
            <form method="post" action="{{ route('participants.reveal') }}" class="form">
                @csrf
                <div class="field">
                    <label for="token">Token pessoal</label>
                    <input id="token" name="token" type="text" placeholder="Ex.: 0472" inputmode="numeric" maxlength="35" autocomplete="off" autocapitalize="off" spellcheck="false" required>
                </div>
                <button class="button" type="submit">Consultar com meu token <span aria-hidden="true">→</span></button>
            </form>
        @endif
    </section>
@endsection
