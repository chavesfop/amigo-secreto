@extends('secret-santa.layout')

@push('metadata')
    <meta name="description" content="Participe do Amigo Secreto da família e descubra quem você vai presentear.">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:title" content="Amigo Secreto em Família">
    <meta property="og:description" content="Participe da brincadeira e descubra quem você vai presentear.">
    <meta property="og:url" content="{{ route('home') }}">
    <meta property="og:image" content="{{ asset('convite-amigo-secreto.jpg') }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Convite do Amigo Secreto em Família com dois presentes embrulhados.">
@endpush

@section('content')
    <section class="hero">
        <div class="hero-content">
            <div class="event-status"><span aria-hidden="true"></span>{{ $hasDrawn ? 'Sorteio realizado' : 'Inscrições abertas' }}</div>
            <h1>Amigo secreto<br><em>em família.</em></h1>
            <p>{{ $hasDrawn ? 'Chegou a hora de descobrir quem você vai presentear. Tenha seu token em mãos!' : 'Entre na brincadeira, guarde seu token e descubra quem você vai presentear quando o sorteio sair.' }}</p>
            <div class="hero-actions">
                @if ($hasDrawn)
                    <a class="button button-gold" href="{{ route('participants.consult') }}">Consultar meu sorteio <span aria-hidden="true">→</span></a>
                @else
                    <a class="button button-gold" href="{{ route('participants.register') }}">Quero participar <span aria-hidden="true">→</span></a>
                @endif
                <a class="hero-share" href="https://wa.me/?text={{ rawurlencode('Vamos participar do Amigo Secreto em Família? 🎁 '.route('home')) }}">Compartilhar no WhatsApp <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <div class="gift-art" aria-hidden="true">
            <div class="art-orbit"></div>
            <span class="spark spark-one">✦</span><span class="spark spark-two">✧</span>
            <span class="spark spark-three">✦</span><span class="spark spark-four">✧</span>
            <div class="package package-back"><span class="package-ribbon"></span></div>
            <div class="package package-front"><span class="package-ribbon"></span><span class="bow"></span></div>
            <div class="gift-tag"><span>Para<br>você</span></div>
        </div>
    </section>

    <section class="home-actions" aria-label="Acesso dos participantes">
        @unless ($hasDrawn)
            <article class="action-card">
                <div class="card-icon" aria-hidden="true">✉</div>
                <div>
                    <h2>Faça sua inscrição</h2>
                    <p>Cadastre seu nome e e-mail. Seu token pessoal aparece na tela assim que você concluir.</p>
                    <a class="text-link" href="{{ route('participants.register') }}">Fazer inscrição <span aria-hidden="true">→</span></a>
                </div>
            </article>
        @endunless
        <article class="action-card">
            <div class="card-icon card-icon-warm" aria-hidden="true">✦</div>
            <div>
                <h2>Já tem seu token?</h2>
                <p>Use o código do cadastro para consultar quem você tirou assim que o sorteio estiver liberado.</p>
                <a class="text-link" href="{{ route('participants.consult') }}">Consultar meu sorteio <span aria-hidden="true">→</span></a>
            </div>
        </article>
    </section>
@endsection
