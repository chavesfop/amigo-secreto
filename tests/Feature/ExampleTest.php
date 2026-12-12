<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shares_a_public_invitation_without_starting_a_session(): void
    {
        config(['session.driver' => 'database']);

        $this->get('https://amigo-secreto.example/')
            ->assertOk()
            ->assertHeaderMissing('Set-Cookie')
            ->assertSee('property="og:image" content="https://amigo-secreto.example/convite-amigo-secreto.jpg"', false)
            ->assertSee('property="og:url" content="https://amigo-secreto.example"', false)
            ->assertSee(rawurlencode('Vamos participar do Amigo Secreto em Família? 🎁 https://amigo-secreto.example'));

        $this->assertDatabaseEmpty('sessions');
    }
}
