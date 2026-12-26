<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeadPipelineTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email): User
    {
        return User::create(['name' => 'Demo', 'email' => $email, 'password' => 'test-password']);
    }
    private function lead(): array
    {
        return ['company' => 'Example Retail', 'contact_name' => 'Demo Contact',
            'contact_email' => 'buyer@example.test', 'estimated_value_cents' => 45000];
    }
    public function test_authenticated_user_can_advance_lead_and_view_audit(): void
    {
        Sanctum::actingAs($this->user('first@example.test'));
        $id = $this->postJson('/api/leads', $this->lead())->assertCreated()->assertJsonPath('stage', 'new')->json('id');
        $this->postJson("/api/leads/{$id}/transition", ['stage' => 'qualified'])->assertOk();
        $this->postJson("/api/leads/{$id}/transition", ['stage' => 'proposal'])->assertOk();
        $this->postJson("/api/leads/{$id}/transition", ['stage' => 'won'])->assertOk()->assertJsonPath('stage', 'won');
        $this->getJson("/api/leads/{$id}")->assertOk()->assertJsonCount(4, 'activities');
        $this->postJson("/api/leads/{$id}/transition", ['stage' => 'new'])->assertUnprocessable();
        $this->assertDatabaseCount('lead_activities', 4);
        $this->getJson('/api/leads?stage=won')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/leads/summary')->assertOk()->assertJsonFragment(['stage' => 'won', 'lead_count' => 1, 'total_value_cents' => 45000]);
    }
    public function test_invalid_transitions_do_not_write_audit(): void
    {
        Sanctum::actingAs($this->user('first@example.test'));
        $id = $this->postJson('/api/leads', $this->lead())->assertCreated()->json('id');
        $this->postJson("/api/leads/{$id}/transition", ['stage' => 'won'])->assertUnprocessable();
        $this->assertDatabaseHas('leads', ['id' => $id, 'stage' => 'new']);
        $this->assertDatabaseCount('lead_activities', 1);
    }
    public function test_tenant_isolation_and_guest_access(): void
    {
        $this->getJson('/api/leads')->assertUnauthorized();
        Sanctum::actingAs($this->user('first@example.test'));
        $id = $this->postJson('/api/leads', $this->lead())->assertCreated()->json('id');
        Sanctum::actingAs($this->user('second@example.test'));
        $this->getJson("/api/leads/{$id}")->assertNotFound();
        $this->postJson("/api/leads/{$id}/transition", ['stage' => 'qualified'])->assertNotFound();
        $this->getJson('/api/leads')->assertOk()->assertJsonPath('total', 0);
    }
    public function test_invalid_input_rejected(): void
    {
        Sanctum::actingAs($this->user('first@example.test'));
        $this->postJson('/api/leads', ['company' => 'Example'])->assertUnprocessable()->assertJsonValidationErrors('contact_email');
    }
}
