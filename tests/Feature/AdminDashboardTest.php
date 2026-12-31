<?php

namespace Tests\Feature;

use App\Models\{Payment, Plan, Subscription, Ticket, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name, bool $admin = false): User
    {
        return User::create(['username' => $name, 'email' => "$name@example.com", 'password' => Hash::make('secret123'), 'email_verified_at' => now(), 'is_admin' => $admin]);
    }

    public function test_dashboard_renders_kpis_todo_and_six_month_revenue(): void
    {
        $admin = $this->user('chef', true);
        $member = $this->user('membre');
        $plan = Plan::create(['name' => 'Essentiel', 'price' => 6, 'billing_cycle' => 'quarterly', 'max_devices' => 2, 'is_active' => true]);
        $sub = Subscription::create(['user_id' => $member->id, 'plan_id' => $plan->id, 'status' => 'active', 'current_period_start' => now()->subDays(100), 'current_period_end' => now()->subDay()]);
        Payment::create(['user_id' => $member->id, 'subscription_id' => $sub->id, 'amount' => 6, 'currency' => 'eur', 'status' => 'succeeded']);
        Payment::create(['user_id' => $member->id, 'subscription_id' => $sub->id, 'amount' => 6, 'currency' => 'eur', 'status' => 'failed']);
        Ticket::create(['user_id' => $member->id, 'subject' => 'Aide', 'status' => 'open', 'priority' => 'medium', 'category' => 'other']);

        $response = $this->actingAs($admin)->get('/admin')->assertOk();
        $response->assertSee('À traiter')->assertSee('abonnements en retard')->assertSee('paiements échoués');
        // MRR : 6 € par trimestre = 2 €/mois
        $response->assertSee('2,00', false);
        $response->assertViewHas('overdueSubs', 1)->assertViewHas('failedPaymentsMonth', 1);
        $this->assertCount(6, $response->viewData('monthlyRevenue'));
        $this->assertSame(6.0, (float) $response->viewData('monthlyRevenue')->last());
    }

    public function test_dashboard_with_no_data_shows_nothing_to_do(): void
    {
        $this->actingAs($this->user('chef', true))->get('/admin')->assertOk()->assertSee('Rien à traiter');
    }

    public function test_customer_dashboard_survives_a_missing_wallet(): void
    {
        $this->actingAs($this->user('membre'))->get('/portal')->assertOk();
    }
}
