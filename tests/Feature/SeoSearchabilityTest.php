<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoSearchabilityTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Test that dynamic sitemap.xml returns 200 and valid XML.
     */
    public function test_sitemap_xml_returns_valid_xml(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $response->assertSee('<urlset', false);
        $response->assertSee('<loc>', false);
        $response->assertSee('/about', false);
        $response->assertSee('/programs', false);
        $response->assertSee('/admissions', false);
        $response->assertSee('/announcements', false);
        $response->assertSee('/calendar', false);
        $response->assertSee('/contact', false);
        $response->assertSee('/handbook', false);
    }

    /**
     * Test that robots.txt returns 200 and contains crawler directives.
     */
    public function test_robots_txt_contains_valid_rules(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertStatus(200);
        $response->assertSee('User-agent: *', false);
        $response->assertSee('Content-Signal: search=yes, ai-input=yes, ai-train=no', false);
        $response->assertSee('Disallow: /admin/', false);
        $response->assertSee('Disallow: /student/', false);
        $response->assertSee('Disallow: /teacher/', false);
        $response->assertSee('Disallow: /parent/', false);
        $response->assertSee('Disallow: /login', false);
        $response->assertSee('Allow: /llms.txt', false);
        $response->assertSee('Allow: /.well-known/mcp/server-card.json', false);
        $response->assertSee('Sitemap:', false);
    }

    /**
     * Test that structured data includes Organization, LocalBusiness, sameAs links, and multiple schema types.
     */
    public function test_structured_data_has_complete_organization_sameas_and_multiple_types(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $content = $response->getContent();

        // Check Organization & LocalBusiness & multi-type JSON-LD nodes
        $this->assertStringContainsString('"@type": "Organization"', $content);
        $this->assertStringContainsString('"@type": "LocalBusiness"', $content);
        $this->assertStringContainsString('"@type": "School"', $content);
        $this->assertStringContainsString('"@type": "WebSite"', $content);
        $this->assertStringContainsString('"@type": "WebPage"', $content);
        $this->assertStringContainsString('"@type": "BreadcrumbList"', $content);
        $this->assertStringContainsString('"@type": "Service"', $content);
        $this->assertStringContainsString('"@type": "Course"', $content);
        $this->assertStringContainsString('"@type": "FAQPage"', $content);

        // Check sameAs links
        $this->assertStringContainsString('"sameAs"', $content);
        $this->assertStringContainsString('facebook.com', $content);
    }

    /**
     * Test that /llms.txt and /llms-full.txt return HTTP 200 and summarize key pages.
     */
    public function test_llms_txt_and_llms_full_txt_are_served(): void
    {
        $response = $this->get('/llms.txt');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/markdown', $response->headers->get('Content-Type'));
        $response->assertSee('# Christ Centered Academy of Lipa City Inc. (CCALCI)', false);
        $response->assertSee('/about', false);
        $response->assertSee('/programs', false);
        $response->assertSee('/admissions', false);

        $fullResponse = $this->get('/llms-full.txt');
        $fullResponse->assertStatus(200);
        $this->assertStringContainsString('text/markdown', $fullResponse->headers->get('Content-Type'));
        $fullResponse->assertSee('Full Reference', false);
    }

    /**
     * Test that homepage and public pages serve Markdown when Accept: text/markdown is requested.
     */
    public function test_homepage_serves_markdown_when_agent_requests_it(): void
    {
        $response = $this->get('/', ['Accept' => 'text/markdown']);

        $response->assertStatus(200);
        $this->assertStringContainsString('text/markdown', $response->headers->get('Content-Type'));
        $response->assertSee('# Christ Centered Academy of Lipa City Inc. (CCALCI)', false);
        $response->assertDontSee('<!DOCTYPE html>', false);
    }

    /**
     * Test that homepage advertises resources via RFC 8288 Link headers.
     */
    public function test_homepage_emits_rfc8288_link_headers(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $linkHeader = $response->headers->get('Link');
        $this->assertNotNull($linkHeader);
        $this->assertStringContainsString('/llms.txt>; rel="llms-txt"', $linkHeader);
        $this->assertStringContainsString('rel="alternate"; type="text/markdown"', $linkHeader);
        $this->assertStringContainsString('/.well-known/mcp/server-card.json>; rel="mcp-server-card"', $linkHeader);
    }

    /**
     * Test that WebMCP tools and form annotations are exposed on page load.
     */
    public function test_site_exposes_webmcp_tools_to_in_browser_agents(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('navigator.modelContext.registerTool', false);
        $response->assertSee('get_school_info', false);
        $response->assertSee('ask_cca_assistant', false);
        $response->assertSee('toolname="ask_cca_assistant"', false);
        $response->assertSee('tooldescription="', false);
    }

    /**
     * Test that MCP Server Card (SEP-1649) is published at /.well-known/mcp/server-card.json.
     */
    public function test_mcp_server_card_is_published(): void
    {
        $response = $this->get('/.well-known/mcp/server-card.json');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'name',
            'version',
            'endpoint',
            'capabilities',
            'tools',
            'resources',
        ]);
        $response->assertJsonPath('version', '1.0.0');
    }

    /**
     * Test that public pages have canonical, meta robots, verification, and schema tags.
     */
    public function test_public_pages_have_comprehensive_seo_tags(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('<meta name="robots" content="index, follow', false);
        $response->assertSee('<meta name="google-site-verification" content="google48eeff449f90cdfd">', false);
        $response->assertSee('<link rel="canonical"', false);
        $response->assertSee('<meta property="og:title"', false);
        $response->assertSee('<meta name="twitter:card"', false);
        $response->assertSee('https://schema.org', false);
        $response->assertSee('Christ Centered Academy of Lipa City Inc.', false);
    }

    /**
     * Test that portal login has noindex to avoid indexing non-public areas.
     */
    public function test_login_page_has_noindex(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    /**
     * Test that the artisan sitemap:generate command executes successfully.
     */
    public function test_artisan_sitemap_generate_command(): void
    {
        $this->artisan('sitemap:generate')
            ->assertSuccessful();

        $this->assertFileExists(public_path('sitemap.xml'));
    }
}
