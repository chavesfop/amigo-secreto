@extends('secret-santa.layout')

@section('title', 'Inscrição · Amigo Secreto')

@section('content')
    <section class="panel form-panel">
        <a class="back-link" href="{{ route('home') }}"><span aria-hidden="true">←</span> Início</a>
        <h1>{{ $hasDrawn ? 'Inscrições encerradas' : 'Entre na brincadeira' }}</h1>
        @if ($hasDrawn)
            <p>O sorteio já aconteceu. Se você se cadastrou, use seu token para consultar o resultado.</p>
            <a class="button" href="{{ route('participants.consult') }}">Consultar meu sorteio</a>
        @else
            <p>Preencha seus dados para participar e receber seu token pessoal.</p>
            @include('secret-santa.errors')
            <form method="post" action="{{ route('participants.store') }}" class="form">
                @csrf
                <div class="field">
                    <label for="name">Seu nome</label>
                    <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
                </div>
                <div class="field">
                    <label for="email">Seu e-mail</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required>
                </div>
                <button class="button" type="submit">Concluir inscrição <span aria-hidden="true">→</span></button>
            </form>
        @endif
    </section>
@endsection
