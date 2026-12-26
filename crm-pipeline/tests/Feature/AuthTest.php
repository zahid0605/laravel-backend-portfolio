<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_bad_credentials_are_rejected(): void
    {
        User::create(['name' => 'Demo', 'email' => 'sample@example.test', 'password' => 'secret-password']);
        $this->postJson('/api/login', ['email' => 'sample@example.test', 'password' => 'wrong'])->assertUnprocessable();
    }

    public function test_token_can_be_issued_and_revoked(): void
    {
        User::create(['name' => 'Demo', 'email' => 'sample@example.test', 'password' => 'secret-password']);
        $token = $this->postJson('/api/login', ['email' => 'sample@example.test', 'password' => 'secret-password'])
            ->assertOk()->json('token');
        $this->assertNotEmpty($token);
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('email', 'sample@example.test');
        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
