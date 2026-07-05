<?php

namespace Tests\Unit\Domains\Vault\ManageContact\Api\Controllers;

use App\Models\Contact;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\ApiTestCase;

class ContactApiControllerTest extends ApiTestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_gets_a_list_of_contacts(): void
    {
        $user = $this->createUser(['read']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_VIEW);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        $response = $this->get('/api/contacts');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                [
                    'id',
                    'first_name',
                    'last_name',
                    'is_favorite',
                    'personal_note',
                ],
            ],
        ]);
    }

    /** @test */
    public function it_gets_a_single_contact(): void
    {
        $user = $this->createUser(['read']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_VIEW);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'is_favorite' => true,
            'personal_note' => 'Met at conference',
        ]);

        $response = $this->get("/api/contacts/{$contact->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $contact->id,
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'is_favorite' => true,
                'personal_note' => 'Met at conference',
            ],
        ]);
    }

    /** @test */
    public function it_marks_a_contact_as_favorite(): void
    {
        $user = $this->createUser(['write']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_EDIT);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $response = $this->post("/api/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $contact->id,
                'is_favorite' => true,
            ],
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => true,
        ]);
    }

    /** @test */
    public function it_removes_favorite_from_a_contact(): void
    {
        $user = $this->createUser(['write']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_EDIT);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
        ]);

        $response = $this->delete("/api/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $contact->id,
                'is_favorite' => false,
            ],
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => false,
        ]);
    }

    /** @test */
    public function it_toggles_favorite_status(): void
    {
        $user = $this->createUser(['write']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_EDIT);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $response = $this->patch("/api/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $contact->id,
                'is_favorite' => true,
            ],
        ]);

        $response = $this->patch("/api/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $contact->id,
                'is_favorite' => false,
            ],
        ]);
    }

    /** @test */
    public function it_updates_a_personal_note(): void
    {
        $user = $this->createUser(['write']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_EDIT);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => null,
        ]);

        $response = $this->putJson("/api/contacts/{$contact->id}/note", [
            'personal_note' => 'This is a test note',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $contact->id,
                'personal_note' => 'This is a test note',
            ],
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => 'This is a test note',
        ]);
    }

    /** @test */
    public function it_clears_a_personal_note(): void
    {
        $user = $this->createUser(['write']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_EDIT);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Old note',
        ]);

        $response = $this->putJson("/api/contacts/{$contact->id}/note", [
            'personal_note' => null,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'id' => $contact->id,
                'personal_note' => null,
            ],
        ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => null,
        ]);
    }

    /** @test */
    public function it_filters_contacts_by_favorite(): void
    {
        $user = $this->createUser(['read']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_VIEW);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
        ]);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $response = $this->get('/api/contacts?favorite=1');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
    }

    /** @test */
    public function it_searches_contacts_by_name(): void
    {
        $user = $this->createUser(['read']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_VIEW);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
        ]);

        $response = $this->get('/api/contacts?search=John');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.first_name', 'John');
    }

    /** @test */
    public function it_filters_and_searches_contacts_together(): void
    {
        $user = $this->createUser(['read']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_VIEW);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'is_favorite' => true,
        ]);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Smith',
            'is_favorite' => false,
        ]);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'is_favorite' => true,
        ]);

        $response = $this->get('/api/contacts?favorite=1&search=John');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.first_name', 'John');
    }

    /** @test */
    public function it_gets_statistics(): void
    {
        $user = $this->createUser(['read']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_VIEW);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'personal_note' => 'Has a note',
        ]);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
            'personal_note' => null,
        ]);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'personal_note' => 'Another note',
        ]);

        $response = $this->get('/api/contacts/stats');

        $response->assertStatus(200);
        $response->assertJson([
            'total_contacts' => 3,
            'favorite_contacts' => 2,
            'contacts_with_notes' => 2,
        ]);
    }

    /** @test */
    public function it_lists_favorite_contacts(): void
    {
        $user = $this->createUser(['read']);
        $vault = $this->createVaultUser($user, Vault::PERMISSION_VIEW);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
        ]);

        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $response = $this->get('/api/contacts/favorites');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
    }

    /** @test */
    public function it_returns_404_for_nonexistent_contact(): void
    {
        $this->createUser(['read']);

        $response = $this->get('/api/contacts/nonexistent-id');

        $response->assertStatus(404);
    }
}
