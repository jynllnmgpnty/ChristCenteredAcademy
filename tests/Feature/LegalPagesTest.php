<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Test that the Terms of Use page loads successfully and contains essential legal terms.
     */
    public function test_terms_of_use_page_loads_and_contains_contractual_clauses(): void
    {
        $response = $this->get('/terms');

        $response->assertStatus(200);
        $response->assertSee('Terms of Use');
        $response->assertSee('Acceptance of Terms');
        $response->assertSee('Christ-Centered Academy of Lipa City Inc.');
        $response->assertSee('Confidentiality of Academic Records');
        $response->assertSee('Acceptable Use Policy');
        $response->assertSee('Republic Act No. 8792');
    }

    /**
     * Test that the Privacy Notice page loads successfully and contains R.A. 10173 compliance details.
     */
    public function test_privacy_notice_page_loads_and_contains_ra_10173_citations(): void
    {
        $response = $this->get('/privacy');

        $response->assertStatus(200);
        $response->assertSee('Privacy Notice');
        $response->assertSee('Republic Act No. 10173');
        $response->assertSee('Data Privacy Act of 2012');
        $response->assertSee('Personal Information Controller');
        $response->assertSee('Data Protection Officer');
        $response->assertSee('DepEd Order No. 40, s. 2012');
    }

    /**
     * Test that public website footer includes clickable links to Terms of Use and Privacy Notice.
     */
    public function test_public_footer_contains_legal_links(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee(route('terms'));
        $response->assertSee(route('privacy'));
        $response->assertSee('Terms of Use');
        $response->assertSee('Privacy Notice');
    }

    /**
     * Test that portal login page displays Terms of Use and Privacy Notice compliance notices and checkbox.
     */
    public function test_portal_login_contains_legal_notices_and_consent_checkbox(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee(route('terms'));
        $response->assertSee(route('privacy'));
        $response->assertSee('Terms of Use');
        $response->assertSee('Privacy Notice');

        // Check specific role login view for explicit consent checkbox
        $studentLogin = $this->get('/login/student');
        $studentLogin->assertStatus(200);
        $studentLogin->assertSee('id="terms_consent"', false);
        $studentLogin->assertSee('name="terms"', false);
        $studentLogin->assertSee('I agree to the', false);
        $studentLogin->assertSee('Terms and Conditions', false);
        $studentLogin->assertSee('Privacy Policy', false);
    }

    /**
     * Test that backend validation enforces terms consent when required.
     */
    public function test_login_enforces_terms_consent_validation(): void
    {
        // Missing terms consent should fail validation when enforced
        $response = $this->post('/login', [
            'login'              => 'test.user@ccalipacity.edu.ph',
            'password'           => 'Secret123!',
            'test_enforce_terms' => 1,
        ]);

        $response->assertSessionHasErrors(['terms']);

        // Providing accepted terms consent passes the terms validation
        $responseWithConsent = $this->post('/login', [
            'login'              => 'test.user@ccalipacity.edu.ph',
            'password'           => 'Secret123!',
            'terms'              => '1',
            'test_enforce_terms' => 1,
        ]);

        // Should not have errors on 'terms'
        $responseWithConsent->assertSessionDoesntHaveErrors(['terms']);
    }

    /**
     * Test that sitemap and robots.txt include the new legal endpoints.
     */
    public function test_sitemap_and_robots_contain_terms_and_privacy(): void
    {
        $robots = $this->get('/robots.txt');
        $robots->assertStatus(200);
        $robots->assertSee('Allow: /terms');
        $robots->assertSee('Allow: /privacy');

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200);
        $sitemap->assertSee('/terms');
        $sitemap->assertSee('/privacy');
    }
}
