<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProspectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_view_prospects_and_admin_can_search_filter_and_paginate(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customerUser = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $this->actingAs($customerUser)->get(route('admin.prospects.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.prospects.index'))->assertOk()->assertSee('Semua prospek');
        $this->get(route('home'))->assertOk()
            ->assertSee('Akun media sosial resmi belum dikonfigurasi.')
            ->assertDontSee('Demo @Rotikitaa1')
            ->assertDontSee('https://www.instagram.com/rotikitaa1/', false)
            ->assertDontSee('https://www.tiktok.com/@rotikitaa1', false);
        foreach (range(1, 13) as $number) {
            Prospect::create(['name' => "Prospek {$number}", 'source' => 'other', 'status' => 'new']);
        }
        $match = Prospect::create(['name' => 'Rani Instagram', 'source' => 'instagram', 'status' => 'new']);
        $this->get(route('admin.prospects.show', $match))->assertOk()
            ->assertSee('Akun media sosial demo')
            ->assertSee('https://www.instagram.com/rotikitaa1/', false)
            ->assertSee('https://www.tiktok.com/@rotikitaa1', false);
        Prospect::create(['name' => 'Budi TikTok', 'source' => 'tiktok', 'status' => 'lost']);
        $this->get(route('admin.prospects.index', ['q' => 'Rani', 'source' => 'instagram', 'status' => 'new']))->assertOk()->assertSee($match->name)->assertDontSee('Budi TikTok');
        $this->get(route('admin.prospects.index'))->assertOk()->assertSee('page=2');
    }

    public function test_admin_can_create_update_and_convert_prospect_to_existing_customer_only_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);
        $payload = ['name' => 'Nadia', 'email' => 'nadia@example.test', 'phone' => '08123456789', 'source' => 'tiktok', 'status' => 'interested', 'notes' => 'Minta katalog', 'follow_up_at' => now()->addDay()->format('Y-m-d H:i:s')];
        $this->post(route('admin.prospects.store'), $payload)->assertRedirect();
        $prospect = Prospect::where('email', 'nadia@example.test')->firstOrFail();
        $this->post(route('admin.prospects.store'), $payload)->assertSessionHasErrors(['email', 'phone']);
        $this->put(route('admin.prospects.update', $prospect), array_merge($payload, ['status' => 'follow_up']))->assertRedirect(route('admin.prospects.show', $prospect));
        $customer = Customer::create(['customer_code' => 'CUST-PROSPECT-1', 'full_name' => 'Nadia', 'contact_email' => 'nadia@example.test']);
        $this->patch(route('admin.prospects.convert', $prospect), ['customer_id' => $customer->id])->assertRedirect();
        $this->assertDatabaseHas('prospects', ['id' => $prospect->id, 'status' => 'converted', 'converted_customer_id' => $customer->id]);
        $this->assertDatabaseCount('customers', 1);
        $second = Prospect::create(['name' => 'Customer lain']);
        $this->patch(route('admin.prospects.convert', $second), ['customer_id' => $customer->id])->assertStatus(422);
        $this->assertDatabaseMissing('prospects', ['id' => $second->id, 'converted_customer_id' => $customer->id]);
    }

    public function test_create_requires_name_and_conversion_must_use_existing_customer_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.prospects.store'), [])->assertSessionHasErrors(['name', 'source', 'status']);
        $this->post(route('admin.prospects.store'), ['name' => 'Riko', 'source' => 'website', 'status' => 'converted'])->assertSessionHasErrors(['status']);
    }
}
