<?php

namespace Tests\Feature;

use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SecretSantaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function registration_issues_a_one_time_token_and_rejects_duplicate_email(): void
    {
        $registration = ['name' => 'Ana da Silva', 'email' => 'Ana@example.com'];

        $this->post(route('participants.store'), $registration)->assertRedirectToRoute('participants.token');
        $tokenPage = $this->get(route('participants.token'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        self::assertSame(1, preg_match('/id="issued-token" type="text" value="([0-9]{4})"/', $tokenPage->getContent(), $matches));

        $token = $matches[1];
        $this->assertDatabaseHas('participants', [
            'name' => 'Ana da Silva',
            'email' => 'ana@example.com',
            'token_hash' => hash_hmac('sha256', 'amigo-secreto:'.$token, (string) config('app.key')),
        ]);

        $this->get(route('participants.token'))->assertRedirectToRoute('participants.register');
        $this->from(route('participants.register'))
            ->post(route('participants.store'), ['name' => 'Outra Ana', 'email' => 'ana@example.com'])
            ->assertRedirectToRoute('participants.register')
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('participants', 1);

        $this->post(route('participants.reveal'), ['token' => $token])
            ->assertOk()
            ->assertSee('Sorteio pendente')
            ->assertDontSee('Abrir meu presente')
            ->assertSee('Ana da Silva');
    }

    #[Test]
    public function invalid_tokens_are_rejected_without_flashing_the_input(): void
    {
        $this->from(route('participants.consult'))
            ->post(route('participants.reveal'), ['token' => 'invalid'])
            ->assertRedirectToRoute('participants.consult')
            ->assertSessionHasErrors('token')
            ->assertSessionMissing('_old_input.token');

        $this->from(route('participants.consult'))
            ->post(route('participants.reveal'), ['token' => '9110'])
            ->assertRedirectToRoute('participants.consult')
            ->assertSessionHasErrors(['token' => 'Token não encontrado. Confira o código salvo no cadastro.'])
            ->assertSessionMissing('_old_input.token');
    }

    #[Test]
    public function previously_issued_tokens_still_work_when_pasted(): void
    {
        $token = str_repeat('b', 32);
        Participant::factory()->create(['name' => 'Inscrição anterior', 'token_hash' => hash('sha256', $token)]);

        $this->post(route('participants.reveal'), ['token' => implode('-', str_split(strtoupper($token), 8))])
            ->assertOk()
            ->assertSee('Inscrição anterior');
    }

    #[Test]
    public function only_failed_lookups_count_toward_the_attempt_limit(): void
    {
        $token = '0027';
        Participant::factory()->create(['token_hash' => hash_hmac('sha256', 'amigo-secreto:'.$token, (string) config('app.key'))]);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post(route('participants.reveal'), ['token' => $token])->assertOk();
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('participants.reveal'), ['token' => '0028'])->assertSessionHasErrors('token');
        }

        $this->post(route('participants.reveal'), ['token' => '0028'])
            ->assertTooManyRequests()
            ->assertSee('Muitas tentativas')
            ->assertHeader('Retry-After');
    }

    #[Test]
    public function organizer_can_login_and_only_organizers_can_access_the_panel(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('login');
        $this->post(route('admin.draw'), ['confirmed' => '1'])->assertRedirectToRoute('login');

        $regularUser = User::factory()->create();
        $this->post(route('admin.login'), ['email' => $regularUser->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($regularUser)->get(route('admin.dashboard'))->assertForbidden();
        $this->post(route('admin.draw'), ['confirmed' => '1'])->assertForbidden();

        $organizer = User::factory()->create(['is_admin' => true]);
        $this->post(route('admin.login'), ['email' => $organizer->email, 'password' => 'password'])
            ->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($organizer);
        $this->get(route('admin.dashboard'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('admin.logout'))->assertRedirectToRoute('home');
        $this->assertGuest();
    }

    #[Test]
    public function the_admin_command_creates_an_organizer_with_the_chosen_password(): void
    {
        $this->artisan('amigo-secreto:admin', ['email' => 'Organizador@example.com'])
            ->expectsQuestion('Senha do organizador (mínimo de 12 caracteres)', 'minha-senha-forte')
            ->expectsQuestion('Repita a senha', 'minha-senha-forte')
            ->assertSuccessful();

        $organizer = User::query()->where('email', 'organizador@example.com')->sole();

        $this->post(route('admin.login'), ['email' => $organizer->email, 'password' => 'minha-senha-forte'])
            ->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($organizer);
    }

    #[Test]
    public function only_the_organizer_can_see_existing_four_digit_tokens_in_the_participant_list(): void
    {
        foreach (['Ana' => '0042', 'Bruno' => '9876'] as $name => $token) {
            Participant::factory()->create([
                'name' => $name,
                'token_hash' => hash_hmac('sha256', 'amigo-secreto:'.$token, (string) config('app.key')),
            ]);
        }
        Participant::factory()->create(['name' => 'Carla', 'token_hash' => hash('sha256', str_repeat('b', 32))]);

        $this->get(route('admin.dashboard'))->assertRedirectToRoute('login');
        $this->get(route('participants.consult'))->assertOk()->assertDontSee('<code>0042</code>', false);
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeInOrder(['Ana', '<code>0042</code>', 'Bruno', '<code>9876</code>', 'Carla', 'Indisponível'], false);

        $this->post(route('admin.draw'), ['confirmed' => '1'])->assertRedirectToRoute('admin.dashboard');
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<code>0042</code>', false)
            ->assertSee('<code>9876</code>', false);
    }

    #[Test]
    public function organizer_can_remove_a_participant_before_the_draw_and_revoke_their_token(): void
    {
        $token = '0027';
        $participant = Participant::factory()->create([
            'token_hash' => hash_hmac('sha256', 'amigo-secreto:'.$token, (string) config('app.key')),
        ]);
        $removeUrl = route('admin.participants.destroy', $participant);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($removeUrl)
            ->assertSee('Confirmar remoção');

        $this->post($removeUrl, ['_method' => 'DELETE'])
            ->assertRedirectToRoute('admin.dashboard')
            ->assertSessionHas('status', 'Participante removido.');

        $this->assertModelMissing($participant);
        $this->assertDatabaseHas('revoked_participant_tokens', ['token_hash' => $participant->token_hash]);
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee($participant->email);
        $this->delete($removeUrl)->assertNotFound();

        $this->post(route('participants.reveal'), ['token' => $token])->assertSessionHasErrors('token');
        $this->post(route('participants.store'), ['name' => $participant->name, 'email' => $participant->email])
            ->assertRedirectToRoute('participants.token');

        $this->assertDatabaseMissing('participants', ['token_hash' => $participant->token_hash]);
    }

    #[Test]
    public function only_organizers_can_remove_participants(): void
    {
        $participant = Participant::factory()->create();
        $removeUrl = route('admin.participants.destroy', $participant);

        $this->delete($removeUrl)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->delete($removeUrl)->assertForbidden();

        $this->assertModelExists($participant);
        $this->assertDatabaseEmpty('revoked_participant_tokens');
    }

    #[Test]
    public function organizer_cannot_remove_participants_after_the_draw(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        [$participant, $other] = Participant::factory()->count(2)->create()->all();
        $this->post(route('admin.draw'), ['confirmed' => '1'])->assertRedirectToRoute('admin.dashboard');

        $removeUrl = route('admin.participants.destroy', $participant);
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee($removeUrl);
        $this->from(route('admin.dashboard'))->delete($removeUrl)
            ->assertRedirectToRoute('admin.dashboard')
            ->assertSessionHasErrors('removal');

        self::assertSame($other->id, $participant->refresh()->recipient_id);
        self::assertSame($participant->id, $other->refresh()->recipient_id);
        $this->assertDatabaseEmpty('revoked_participant_tokens');
    }

    #[Test]
    public function draw_requires_confirmation_and_at_least_two_participants(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Participant::factory()->create();

        $this->from(route('admin.dashboard'))->post(route('admin.draw'))->assertSessionHasErrors('confirmed');
        $this->from(route('admin.dashboard'))
            ->post(route('admin.draw'), ['confirmed' => '1'])
            ->assertSessionHasErrors('draw');

        $this->assertDatabaseHas('secret_santa_event', ['id' => 1, 'drawn_at' => null]);
    }

    #[Test]
    public function the_draw_creates_one_cycle_and_only_reveals_the_token_holders_recipient(): void
    {
        $token = '0027';
        $holder = Participant::factory()->create(['name' => 'Patrícia Santos', 'token_hash' => hash_hmac('sha256', 'amigo-secreto:'.$token, (string) config('app.key'))]);
        foreach (['Ana Martins', 'Bruno Ribeiro', 'Carla Oliveira', 'Daniel Costa'] as $name) {
            Participant::factory()->create(['name' => $name]);
        }

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee($holder->email)->assertSee('5 participantes cadastrados');
        $this->post(route('admin.draw'), ['confirmed' => '1'])->assertRedirectToRoute('admin.dashboard');

        $order = Participant::query()->orderBy('delivery_position')->get();
        self::assertSame([1, 2, 3, 4, 5], $order->pluck('delivery_position')->all());
        self::assertSame($order->pluck('id')->skip(1)->push($order[0]->id)->values()->all(), $order->pluck('recipient_id')->all());

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Ordem de entrega')->assertSeeInOrder($order->pluck('email')->all());
        $this->post(route('admin.draw'), ['confirmed' => '1'])->assertSessionHasErrors('draw');
        self::assertSame($order->pluck('recipient_id', 'id')->all(), Participant::query()->orderBy('delivery_position')->pluck('recipient_id', 'id')->all());

        $this->post(route('admin.logout'))->assertRedirectToRoute('home');
        $this->get(route('participants.register'))->assertOk()->assertSee('Inscrições encerradas');
        $this->post(route('participants.store'), ['name' => 'Pessoa atrasada', 'email' => 'late@example.com'])->assertSessionHasErrors('registration');
        $this->assertDatabaseCount('participants', 5);

        $recipient = $holder->refresh()->recipient;
        $other = $order->first(fn (Participant $participant): bool => ! in_array($participant->id, [$holder->id, $recipient->id], true));
        $this->post(route('participants.reveal'), ['token' => $token])
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('<details class="reveal-details">', false)
            ->assertSeeInOrder(['Abrir meu presente', 'Seu amigo secreto é…', $recipient->name])
            ->assertDontSee($recipient->email)
            ->assertDontSee($other->name);
    }

    #[Test]
    public function deliveries_follow_the_draw_order_and_reject_stale_confirmations(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Participant::factory()->count(2)->create();
        $this->post(route('admin.draw'), ['confirmed' => '1'])->assertRedirectToRoute('admin.dashboard');

        [$first, $second] = Participant::query()->orderBy('delivery_position')->get()->all();
        $this->post(route('admin.deliver', $second))->assertSessionHasErrors('delivery');
        $this->post(route('admin.deliver', $first))->assertRedirectToRoute('admin.dashboard');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('1 de 2 presentes entregues');
        $this->post(route('admin.deliver', $first))->assertSessionHasErrors('delivery');
        self::assertNull($second->refresh()->delivered_at);

        $this->post(route('admin.deliver', $second))->assertRedirectToRoute('admin.dashboard');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Todos os presentes foram entregues!');
    }
}
