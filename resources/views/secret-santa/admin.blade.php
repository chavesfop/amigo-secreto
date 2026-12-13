@extends('secret-santa.layout')

@section('title', 'Painel do organizador · Amigo Secreto')

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>Painel do organizador</h1>
            <p>{{ $hasDrawn ? 'Sorteio realizado' : 'Inscrições abertas' }} <span aria-hidden="true">·</span> {{ $participants->count() }} {{ $participants->count() === 1 ? 'participante cadastrado' : 'participantes cadastrados' }}</p>
        </div>
        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="button button-secondary">Sair</button>
        </form>
    </div>

    @if (session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif
    @include('secret-santa.errors')

    @if ($hasDrawn)
        <section class="panel dashboard-card">
            <h2>Troca de presentes</h2>
            <p>{{ $deliveredCount }} de {{ $participants->count() }} presentes entregues</p>
            <progress max="{{ $participants->count() }}" value="{{ $deliveredCount }}" aria-label="Progresso das entregas"></progress>
            @if ($next)
                <p class="next-delivery">Na vez <strong>{{ $next->name }}</strong> entrega para <strong>{{ $next->recipient->name }}</strong>.</p>
                <form method="post" action="{{ route('admin.deliver', $next) }}">
                    @csrf
                    <button type="submit" class="button">Confirmar entrega <span aria-hidden="true">✓</span></button>
                </form>
            @else
                <p class="next-delivery"><strong>Todos os presentes foram entregues!</strong></p>
            @endif
        </section>
    @else
        <section class="panel dashboard-card">
            <h2>Realizar sorteio</h2>
            @if ($participants->count() < 2)
                <p>O sorteio fica disponível quando pelo menos duas pessoas estiverem cadastradas.</p>
            @else
                <p>Confira os nomes abaixo antes de sortear. Ao realizar o sorteio, as inscrições serão encerradas e os resultados ficarão disponíveis.</p>
                <form method="post" action="{{ route('admin.draw') }}" class="form">
                    @csrf
                    <label class="check"><input type="checkbox" name="confirmed" value="1" required> A lista de participantes está completa.</label>
                    <button type="submit" class="button">Realizar sorteio <span aria-hidden="true">✦</span></button>
                </form>
            @endif
        </section>
    @endif

    <section class="panel dashboard-card">
        <h2>{{ $hasDrawn ? 'Ordem de entrega' : 'Lista de participantes' }}</h2>
        @if ($participants->isEmpty())
            <p>Nenhuma inscrição por enquanto.</p>
        @else
            <div class="table-scroll" role="region" aria-label="Lista de participantes" tabindex="0">
                <table @class(['participant-list' => ! $hasDrawn])>
                    <thead>
                        <tr>
                            @if ($hasDrawn)<th scope="col">Ordem</th>@endif
                            <th scope="col">Participante</th>
                            <th scope="col">Token</th>
                            @if ($hasDrawn)
                                <th scope="col">Vai presentear</th>
                                <th scope="col">Entrega</th>
                            @else
                                <th scope="col">Ações</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($participants as $participant)
                            <tr @class(['active-row' => $next?->id === $participant->id])>
                                @if ($hasDrawn)<td>{{ $participant->delivery_position }}</td>@endif
                                <th scope="row">{{ $participant->name }} <small>{{ $participant->email }}</small></th>
                                <td>
                                    @if (isset($tokensByParticipant[$participant->id]))
                                        <code>{{ $tokensByParticipant[$participant->id] }}</code>
                                    @else
                                        <span>Indisponível</span>
                                    @endif
                                </td>
                                @if ($hasDrawn)
                                    <td>{{ $participant->recipient->name }}</td>
                                    <td>
                                        @if ($participant->delivered_at)
                                            <span class="pill completed">Entregue</span>
                                        @elseif ($next?->id === $participant->id)
                                            <span class="pill current">Na vez</span>
                                        @else
                                            <span class="pill">Pendente</span>
                                        @endif
                                    </td>
                                @else
                                    <td>
                                        <details class="remove-participant">
                                            <summary aria-label="Remover {{ $participant->name }}">Remover</summary>
                                            <form method="post" action="{{ route('admin.participants.destroy', $participant) }}">
                                                @csrf
                                                @method('DELETE')
                                                <p>Remover <strong>{{ $participant->name }}</strong>? O token será invalidado.</p>
                                                <button type="submit" class="button button-danger">Confirmar remoção</button>
                                            </form>
                                        </details>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
