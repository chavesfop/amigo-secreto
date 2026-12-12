@extends('secret-santa.layout')

@section('title', 'Entrar · Organização')

@section('content')
    <section class="panel form-panel">
        <a class="back-link" href="{{ route('home') }}"><span aria-hidden="true">←</span> Início</a>
        <h1>Área do organizador</h1>
        <p>Entre para conferir as inscrições, realizar o sorteio e acompanhar as entregas.</p>
        @include('secret-santa.errors')
        <form method="post" action="{{ route('admin.login') }}" class="form">
            @csrf
            <div class="field">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" maxlength="254" required>
            </div>
            <div class="field">
                <label for="password">Senha</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="button" type="submit">Entrar no painel <span aria-hidden="true">→</span></button>
        </form>
    </section>
@endsection
