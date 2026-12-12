<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterParticipantRequest;
use App\Http\Requests\RevealParticipantRequest;
use App\SecretSanta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ParticipantController extends Controller
{
    public function home(SecretSanta $event): View
    {
        return view('secret-santa.home', ['hasDrawn' => $event->hasDrawn()]);
    }

    public function registration(SecretSanta $event): View
    {
        return view('secret-santa.register', ['hasDrawn' => $event->hasDrawn()]);
    }

    public function store(RegisterParticipantRequest $request, SecretSanta $event): RedirectResponse
    {
        $token = $event->register($request->validated('name'), $request->validated('email'));

        return to_route('participants.token')->with('issued_token', Crypt::encryptString($token));
    }

    public function token(Request $request): Response|RedirectResponse
    {
        $issuedToken = $request->session()->pull('issued_token');

        if ($issuedToken === null) {
            return to_route('participants.register');
        }

        return response()->view('secret-santa.token', ['token' => Crypt::decryptString($issuedToken)])
            ->header('Cache-Control', 'no-store, private');
    }

    public function consultation(SecretSanta $event): View
    {
        return view('secret-santa.consult', ['hasDrawn' => $event->hasDrawn()]);
    }

    public function reveal(RevealParticipantRequest $request, SecretSanta $event): Response
    {
        $participant = $event->findParticipant($request->validated('token'));

        if ($participant === null) {
            throw ValidationException::withMessages(['token' => 'Token não encontrado. Confira o código salvo no cadastro.']);
        }

        return response()->view('secret-santa.result', ['participant' => $participant])
            ->header('Cache-Control', 'no-store, private');
    }
}
