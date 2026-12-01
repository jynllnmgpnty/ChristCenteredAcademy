<?php

namespace Tests\Feature\Public;

use Tests\TestCase;

class ContactPageTest extends TestCase
{
    public function test_contact_page_displays_campus_location_and_plus_code()
    {
        $response = $this->get(route('contact'));

        $response->assertStatus(200);
        $response->assertSee('X5HC+28F, Purok 1 Brgy, Lipa City, 4217 Batangas');
        $response->assertSee('X5HC+28F');
        $response->assertSee('Campus Location &amp; Map', false);
        $response->assertSee('id="cca-campus-map"', false);
        $response->assertSee('leaflet', false);
        $response->assertSee('13.977559', false);
        $response->assertSee('121.170747', false);
        $response->assertSee('map-quick-toolbar', false);
        $response->assertSee('switchCcaMapLayer', false);
        $response->assertSee('recenterCcaMap', false);
        $response->assertSee('cca-map-loading-view', false);
        $response->assertSee('cartocdn.com', false);
        $response->assertSee('waze.com', false);
        $response->assertDontSee('sha512-BwHfrr4c9kmRuvx+8U6570u2C8005O45c589725f49021876404780517704144414', false);

        // Verify CSP allows stylesheets and scripts
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString('https://cdnjs.cloudflare.com', $csp);
        $this->assertStringContainsString('https://unpkg.com', $csp);
    }
}

