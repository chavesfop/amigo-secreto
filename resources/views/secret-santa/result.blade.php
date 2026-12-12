@extends('secret-santa.layout')

@section('title', 'Resultado · Amigo Secreto')

@section('content')
    <section class="panel form-panel">
        <a class="back-link" href="{{ route('participants.consult') }}"><span aria-hidden="true">←</span> Voltar à consulta</a>
        @if ($participant->recipient)
            <p class="result-label">Seu amigo secreto é</p>
            <h1 class="recipient-name">{{ $participant->recipient->name }}</h1>
            <p>{{ $participant->name }}, guarde a surpresa até a hora da troca de presentes.</p>
        @else
            <h1>Sorteio pendente</h1>
            <p>{{ $participant->name }}, seu token é válido. Volte com o mesmo código quando o sorteio for realizado.</p>
        @endif
    </section>
@endsection
