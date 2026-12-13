@extends('secret-santa.layout')

@section('title', 'Resultado · Amigo Secreto')

@section('content')
    @if ($participant->recipient)
        <section class="reveal-panel" aria-labelledby="reveal-title">
            <a class="back-link" href="{{ route('participants.consult') }}"><span aria-hidden="true">←</span> Voltar à consulta</a>

            <div class="reveal-stage">
                <div class="reveal-confetti" aria-hidden="true">
                    @for ($piece = 0; $piece < 12; $piece++)
                        <i></i>
                    @endfor
                </div>

                <div class="reveal-gift" aria-hidden="true">
                    <span class="reveal-spark reveal-spark-left">✦</span>
                    <span class="reveal-spark reveal-spark-right">✧</span>
                    <span class="reveal-gift-box"></span>
                    <span class="reveal-gift-lid">
                        <span class="reveal-gift-bow"></span>
                    </span>
                </div>

                <div class="reveal-intro">
                    <h1 id="reveal-title">Chegou a hora!</h1>
                    <p>O seu amigo secreto está aqui dentro, {{ $participant->name }}.</p>
                </div>

                <details class="reveal-details">
                    <summary class="button button-gold reveal-trigger">
                        <span class="reveal-trigger-closed">Abrir meu presente <span aria-hidden="true">✦</span></span>
                        <span class="reveal-trigger-open">Guardar a surpresa</span>
                    </summary>

                    <div class="reveal-answer">
                        <p>Seu amigo secreto é…</p>
                        <h2>{{ $participant->recipient->name }}</h2>
                        <p>Agora é com você. O segredo fica até a troca de presentes!</p>
                    </div>
                </details>
            </div>
        </section>
    @else
        <section class="panel form-panel">
            <a class="back-link" href="{{ route('participants.consult') }}"><span aria-hidden="true">←</span> Voltar à consulta</a>
            <h1>Sorteio pendente</h1>
            <p>{{ $participant->name }}, seu token é válido. Volte com o mesmo código quando o sorteio for realizado.</p>
        </section>
    @endif
@endsection
