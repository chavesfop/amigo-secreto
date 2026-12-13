<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="same-origin">
    <title>@yield('title', 'Amigo Secreto em Família')</title>
    @stack('metadata')
    <link rel="stylesheet" href="{{ asset('secret-santa.css') }}?v=revelacao">
    @stack('scripts')
</head>
<body>
    <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
    <header class="site-header">
        <nav class="container top-nav" aria-label="Menu principal">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark" aria-hidden="true"><span class="gift-icon"></span></span>
                <span>Amigo Secreto<small>EM FAMÍLIA</small></span>
            </a>
            <div class="nav-links">
                <a @if (request()->routeIs('participants.consult', 'participants.reveal')) aria-current="page" @endif href="{{ route('participants.consult') }}">Meu sorteio</a>
                <a class="nav-admin" @if (request()->routeIs('login', 'admin.dashboard')) aria-current="page" @endif href="{{ route('login') }}">Organização</a>
            </div>
        </nav>
    </header>

    <main id="conteudo" class="container page">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <span>Amigo Secreto em Família</span>
            <a href="{{ route('login') }}">Área do organizador <span aria-hidden="true">↗</span></a>
        </div>
    </footer>
</body>
</html>
