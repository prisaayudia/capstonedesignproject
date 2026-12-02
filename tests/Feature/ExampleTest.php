<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $user = User::where('email', 'admin@pastanafisa.id')->firstOrFail();

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
    }
}
