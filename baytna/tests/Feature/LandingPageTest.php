<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_plans_from_config_and_trial_links(): void
    {
        config(['plans.plans.growth.price' => 199]);

        $this->get('/')
            ->assertOk()
            ->assertSee("AED\u{a0}49") // the formatter puts a no-break space after AED
            ->assertSee("AED\u{a0}199")
            ->assertSee("AED\u{a0}349")
            ->assertSee("AED\u{a0}490") // yearly = 10 months
            ->assertSee('2 months free')
            ->assertSee('Up to 10 units, rooms and beds')
            ->assertSee('Unlimited units, rooms and beds')
            ->assertSee('href="/app/register"', false)
            ->assertSee('Flat 1204 above counts as 9.');
    }

    public function test_whatsapp_contact_shows_only_when_a_number_is_set(): void
    {
        config(['services.whatsapp.sales' => '']);
        $this->get('/')->assertOk()->assertDontSee('wa.me', false);

        config(['services.whatsapp.sales' => '050 123 4567']);
        $this->get('/')->assertOk()->assertSee('https://wa.me/971501234567?text=', false);
    }

    public function test_landing_page_follows_the_chosen_language(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('lang="en"', false);
    }
}
