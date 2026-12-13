<?php

namespace App;

use App\Models\Participant;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Random\Engine\Secure;
use Random\Randomizer;

class SecretSanta
{
    private const int TOKEN_COUNT = 10_000;

    public function hasDrawn(): bool
    {
        return $this->event()->whereNotNull('drawn_at')->exists();
    }

    public function register(string $name, string $email): string
    {
        return $this->mutate(function () use ($name, $email): string {
            if ($this->hasDrawn()) {
                throw ValidationException::withMessages(['registration' => 'As inscrições foram encerradas após o sorteio.']);
            }

            if (Participant::query()->where('email', $email)->exists()) {
                throw ValidationException::withMessages(['email' => 'Este e-mail já está cadastrado.']);
            }

            $token = $this->availableToken();

            Participant::query()->create([
                'name' => $name,
                'email' => $email,
                'token_hash' => $this->tokenHash($token),
            ]);

            return $token;
        });
    }

    public function findParticipant(string $token): ?Participant
    {
        return Participant::query()
            ->select('id', 'name', 'recipient_id')
            ->with('recipient:id,name')
            ->where('token_hash', $this->tokenHash($token))
            ->first();
    }

    /**
     * @param  array<int, string>  $hashesByParticipant
     * @return array<int, string>
     */
    public function displayTokens(array $hashesByParticipant): array
    {
        $pending = array_flip($hashesByParticipant);
        $tokens = [];

        for ($number = 0; $number < self::TOKEN_COUNT && $pending !== []; $number++) {
            $token = sprintf('%04d', $number);
            $hash = $this->tokenHash($token);

            if (isset($pending[$hash])) {
                $tokens[$pending[$hash]] = $token;
                unset($pending[$hash]);
            }
        }

        return $tokens;
    }

    public function removeParticipant(int $participantId): void
    {
        $this->mutate(function () use ($participantId): void {
            if ($this->hasDrawn()) {
                throw ValidationException::withMessages(['removal' => 'Só é possível remover participantes antes do sorteio.']);
            }

            $participant = Participant::query()->findOrFail($participantId);

            DB::table('revoked_participant_tokens')->insert(['token_hash' => $participant->token_hash]);

            $participant->delete();
        });
    }

    public function draw(): void
    {
        $this->mutate(function (): void {
            if ($this->hasDrawn()) {
                throw ValidationException::withMessages(['draw' => 'O sorteio já foi realizado.']);
            }

            $participants = Participant::query()->orderBy('id')->get()->all();
            $count = count($participants);

            if ($count < 2) {
                throw ValidationException::withMessages(['draw' => 'Cadastre pelo menos duas pessoas para sortear.']);
            }

            $order = (new Randomizer(new Secure))->shuffleArray($participants);

            foreach ($order as $position => $giver) {
                $giver->recipient()->associate($order[($position + 1) % $count]);
                $giver->delivery_position = $position + 1;
                $giver->save();
            }

            $this->event()->update(['drawn_at' => now()]);
        });
    }

    public function deliver(int $participantId): void
    {
        $this->mutate(function () use ($participantId): void {
            $next = Participant::query()
                ->whereNotNull('delivery_position')
                ->whereNull('delivered_at')
                ->orderBy('delivery_position')
                ->first();

            if ($next?->id !== $participantId) {
                throw ValidationException::withMessages(['delivery' => 'A ordem de entrega mudou. Confira quem está na vez.']);
            }

            $next->delivered_at = now();
            $next->save();
        });
    }

    private function availableToken(): string
    {
        $issuedHashes = array_fill_keys([
            ...Participant::query()->pluck('token_hash')->all(),
            ...DB::table('revoked_participant_tokens')->pluck('token_hash')->all(),
        ], true);
        $candidates = (new Randomizer(new Secure))->shuffleArray(range(0, self::TOKEN_COUNT - 1));

        foreach ($candidates as $candidate) {
            $token = sprintf('%04d', $candidate);

            if (! isset($issuedHashes[$this->tokenHash($token)])) {
                return $token;
            }
        }

        throw ValidationException::withMessages(['registration' => 'Todos os tokens de quatro dígitos já foram emitidos.']);
    }

    private function tokenHash(string $token): string
    {
        if (strlen($token) === 4) {
            return hash_hmac('sha256', 'amigo-secreto:'.$token, (string) config('app.key'));
        }

        return hash('sha256', $token);
    }

    private function event(): Builder
    {
        return DB::table('secret_santa_event')->where('id', 1);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $operation
     * @return TResult
     */
    private function mutate(Closure $operation): mixed
    {
        return DB::transaction(function () use ($operation): mixed {
            // Write before reading to serialize event changes on SQLite as well.
            $this->event()->increment('revision');

            return $operation();
        }, attempts: 3);
    }
}
