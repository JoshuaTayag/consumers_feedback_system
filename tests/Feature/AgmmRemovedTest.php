<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class AgmmRemovedTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    public function test_agmm_and_raffle_pages_are_gone(): void
    {
        $this->actingAsUserWithPermissions();

        foreach (['agmm/on-site/registration', 'agmm/verify', 'agmm/scanner', 'agmm/status', 'agmm/raffle', 'agmm/raffle/remove/1', 'raffle', 'raffle/winners/display', 'export-onsite-winners'] as $uri) {
            $this->get('/'.$uri)->assertNotFound();
        }
        $this->post('/agmm/register')->assertNotFound();
        $this->delete('/raffle/winners')->assertNotFound();
    }

    public function test_agmm_api_routes_are_gone(): void
    {
        foreach (['register', 'account/1', 'agmm-registration/1', 'agmm-pre-registration/1', 'agmm-registration/qr/1', 'agmm-transportation-allowance/1', 'agmm-issue-transportation-allowance/1', 'agmm-verified-registration/1'] as $uri) {
            $this->getJson('/api/'.$uri)->assertNotFound();
        }

        $this->assertFalse(collect(Route::getRoutes())->contains(fn ($route) => str_contains($route->uri(), 'agmm') || str_contains($route->uri(), 'raffle')));
    }

    public function test_home_page_has_no_agmm_buttons(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get('/home')->assertOk()->assertDontSee('AGMA PRE-REGISTRATION')->assertSee('Needs your action');
    }
}
