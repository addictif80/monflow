<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_landing_with_active_plans_only(): void
    {
        Plan::create(['name' => 'Visible', 'price' => 5, 'billing_cycle' => 'monthly', 'max_devices' => 2, 'is_active' => true, 'sort_order' => 1]);
        Plan::create(['name' => 'Masquee', 'price' => 9, 'billing_cycle' => 'monthly', 'max_devices' => 2, 'is_active' => false, 'sort_order' => 2]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Plongez dans')
            ->assertSee('Visible')
            ->assertDontSee('Masquee')
            ->assertSee('/js/landing.js', false);
    }

    public function test_landing_without_plans_hides_pricing_section(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="formules"', false);
    }

    public function test_authenticated_users_are_redirected_to_their_space(): void
    {
        $user = User::create(['username' => 'membre', 'email' => 'membre@example.com', 'password' => Hash::make('secret123'), 'email_verified_at' => now()]);
        $this->actingAs($user)->get('/')->assertRedirect('/portal');

        $admin = User::create(['username' => 'chef', 'email' => 'chef@example.com', 'password' => Hash::make('secret123'), 'email_verified_at' => now(), 'is_admin' => true]);
        $this->actingAs($admin)->get('/')->assertRedirect('/admin');
    }
}
