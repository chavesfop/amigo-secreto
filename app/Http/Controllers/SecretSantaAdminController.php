<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\SecretSanta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SecretSantaAdminController extends Controller
{
    public function index(SecretSanta $event): Response
    {
        $participants = Participant::query()
            ->select('id', 'name', 'email', 'token_hash', 'recipient_id', 'delivery_position', 'delivered_at')
            ->with('recipient:id,name')
            ->orderBy('delivery_position')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $hasDrawn = $participants->first()?->delivery_position !== null;
        $next = $hasDrawn ? $participants->firstWhere('delivered_at', null) : null;

        return response()->view('secret-santa.admin', [
            'participants' => $participants,
            'tokensByParticipant' => $event->displayTokens($participants->pluck('token_hash', 'id')->all()),
            'hasDrawn' => $hasDrawn,
            'next' => $next,
            'deliveredCount' => $participants->whereNotNull('delivered_at')->count(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function draw(Request $request, SecretSanta $event): RedirectResponse
    {
        $request->validate(['confirmed' => ['accepted']], [
            'confirmed.accepted' => 'Confirme que a lista de participantes está completa.',
        ]);

        $event->draw();

        return to_route('admin.dashboard')->with('status', 'Sorteio realizado. Os participantes já podem consultar o resultado.');
    }

    public function destroy(Participant $participant, SecretSanta $event): RedirectResponse
    {
        $event->removeParticipant($participant->id);

        return to_route('admin.dashboard')->with('status', 'Participante removido.');
    }

    public function deliver(Participant $participant, SecretSanta $event): RedirectResponse
    {
        $event->deliver($participant->id);

        return to_route('admin.dashboard')->with('status', 'Entrega confirmada.');
    }
}
