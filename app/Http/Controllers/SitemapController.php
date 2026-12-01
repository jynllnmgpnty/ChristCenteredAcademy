<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\CalendarEvent;
use App\Models\CmsContent;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Return dynamic XML sitemap for search crawlers (Google Search Console).
     */
    public function index(Request $request): Response
    {
        $baseUrl = $request->getSchemeAndHttpHost();
        $xml = $this->buildSitemapXml($baseUrl);

        // Opportunistically synchronize static file in public/ if writable
        try {
            $staticPath = public_path('sitemap.xml');
            if (!file_exists($staticPath) || is_writable($staticPath)) {
                @file_put_contents($staticPath, $xml);
            }
        } catch (\Throwable $e) {
            // Silently continue if permissions restrict disk write
        }

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /**
     * Return dynamic robots.txt content with Content-Signal and absolute sitemap URL.
     */
    public function robots(Request $request): Response
    {
        $baseUrl = rtrim($request->getSchemeAndHttpHost(), '/');
        $sitemapUrl = $baseUrl . '/sitemap.xml';

        $content = "User-agent: *\n"
            . "Content-Signal: search=yes, ai-input=yes, ai-train=no\n"
            . "Allow: /\n"
            . "Allow: /llms.txt\n"
            . "Allow: /llms-full.txt\n"
            . "Allow: /.well-known/mcp/server-card.json\n"
            . "Allow: /build/\n"
            . "Allow: /images/\n"
            . "Allow: /storage/\n\n"
            . "# Public Pages\n"
            . "Allow: /about\n"
            . "Allow: /programs\n"
            . "Allow: /admissions\n"
            . "Allow: /announcements\n"
            . "Allow: /calendar\n"
            . "Allow: /contact\n"
            . "Allow: /handbook\n"
            . "Allow: /student-handbook\n"
            . "Allow: /terms\n"
            . "Allow: /privacy\n\n"
            . "# Disallow Private Portals & Internal System\n"
            . "Disallow: /admin/\n"
            . "Disallow: /teacher/\n"
            . "Disallow: /student/\n"
            . "Disallow: /parent/\n"
            . "Disallow: /api/\n"
            . "Disallow: /login\n"
            . "Disallow: /login/\n"
            . "Disallow: /register\n"
            . "Disallow: /forgot-password\n"
            . "Disallow: /reset-password\n"
            . "Disallow: /change-password\n"
            . "Disallow: /notifications\n\n"
            . "# Sitemaps (Google Search Console & Search Crawlers)\n"
            . "Sitemap: {$sitemapUrl}\n";

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /**
     * Serve /llms.txt summary for AI agents and language models.
     */
    public function llms(Request $request): Response
    {
        $path = public_path('llms.txt');
        $content = is_file($path)
            ? (string) file_get_contents($path)
            : $this->buildPageMarkdown('home', $request->getSchemeAndHttpHost());

        return response($content, 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Access-Control-Allow-Origin' => '*',
            'X-Content-Signal' => 'search=yes, ai-input=yes, ai-train=no',
        ]);
    }

    /**
     * Serve /llms-full.txt comprehensive reference for AI agents.
     */
    public function llmsFull(Request $request): Response
    {
        $path = public_path('llms-full.txt');
        $content = is_file($path)
            ? (string) file_get_contents($path)
            : $this->buildPageMarkdown('home', $request->getSchemeAndHttpHost());

        return response($content, 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Access-Control-Allow-Origin' => '*',
            'X-Content-Signal' => 'search=yes, ai-input=yes, ai-train=no',
        ]);
    }

    /**
     * Publish SEP-1649 MCP Server Card at /.well-known/mcp/server-card.json.
     */
    public function mcpServerCard(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = public_path('.well-known/mcp/server-card.json');
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                return response()->json($decoded, 200, [
                    'Content-Type' => 'application/json; charset=utf-8',
                    'Access-Control-Allow-Origin' => '*',
                ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            }
        }

        $baseUrl = rtrim($request->getSchemeAndHttpHost() ?: 'https://christcenteredlipa.com', '/');

        return response()->json([
            '$schema' => 'https://static.modelcontextprotocol.io/schemas/mcp-server-card/v1.json',
            'schemaVersion' => '1.0',
            'protocolVersion' => '2025-03-26',
            'name' => 'christ-centered-academy-lipa',
            'title' => 'Christ Centered Academy of Lipa City Inc. MCP Server',
            'description' => 'Official Model Context Protocol (MCP) server for Christ Centered Academy of Lipa City Inc. (CCALCI).',
            'version' => '1.0.0',
            'vendor' => [
                'name' => 'Christ Centered Academy of Lipa City Inc.',
                'url' => $baseUrl,
            ],
            'homepage' => $baseUrl,
            'documentationUrl' => $baseUrl . '/llms.txt',
            'endpoint' => $baseUrl . '/api/mcp',
            'url' => $baseUrl . '/api/mcp',
            'transport' => [
                'type' => 'streamable-http',
                'url' => $baseUrl . '/api/mcp',
            ],
            'endpoints' => [
                [
                    'type' => 'streamable-http',
                    'url' => $baseUrl . '/api/mcp',
                ],
            ],
            'authentication' => [
                'type' => 'none',
                'required' => false,
            ],
            'capabilities' => [
                'tools' => ['listChanged' => false],
                'resources' => ['subscribe' => false, 'listChanged' => false],
                'prompts' => ['listChanged' => false],
            ],
        ], 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Access-Control-Allow-Origin' => '*',
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Handle public Model Context Protocol (MCP) HTTP JSON-RPC requests at /api/mcp.
     */
    public function mcpEndpoint(Request $request): \Illuminate\Http\JsonResponse
    {
        $baseUrl = rtrim($request->getSchemeAndHttpHost() ?: 'https://christcenteredlipa.com', '/');
        $tools = [
            [
                'name' => 'get_school_info',
                'description' => 'Retrieve official school profile, address, contact details, office hours, mission, vision, and grade levels offered by Christ Centered Academy of Lipa City Inc.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'section' => [
                            'type' => 'string',
                            'enum' => ['all', 'overview', 'contact', 'programs', 'admissions', 'faq'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'get_public_page_markdown',
                'description' => 'Fetch the clean Markdown representation of any public page on christcenteredlipa.com.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'page' => [
                            'type' => 'string',
                            'enum' => ['home', 'about', 'programs', 'admissions', 'announcements', 'calendar', 'contact', 'handbook', 'terms', 'privacy'],
                        ],
                    ],
                    'required' => ['page'],
                ],
            ],
        ];

        if ($request->isMethod('GET')) {
            return response()->json([
                'name' => 'christ-centered-academy-lipa',
                'version' => '1.0.0',
                'protocolVersion' => '2025-03-26',
                'capabilities' => [
                    'tools' => ['listChanged' => false],
                    'resources' => ['subscribe' => false, 'listChanged' => false],
                ],
                'tools' => $tools,
            ], 200, ['Access-Control-Allow-Origin' => '*']);
        }

        $payload = $request->json()->all();
        $id = $payload['id'] ?? null;
        $method = $payload['method'] ?? 'initialize';
        $params = $payload['params'] ?? [];

        $result = match ($method) {
            'initialize' => [
                'protocolVersion' => '2025-03-26',
                'serverInfo' => [
                    'name' => 'christ-centered-academy-lipa',
                    'version' => '1.0.0',
                ],
                'capabilities' => [
                    'tools' => ['listChanged' => false],
                    'resources' => ['subscribe' => false, 'listChanged' => false],
                ],
            ],
            'tools/list' => ['tools' => $tools],
            'tools/call' => [
                'content' => [
                    [
                        'type' => 'text',
                        'text' => $this->buildPageMarkdown($params['arguments']['page'] ?? 'home', $baseUrl),
                    ],
                ],
                'isError' => false,
            ],
            'resources/list' => [
                'resources' => [
                    [
                        'uri' => $baseUrl . '/llms.txt',
                        'name' => 'LLMs Summary',
                        'mimeType' => 'text/markdown',
                    ],
                    [
                        'uri' => $baseUrl . '/llms-full.txt',
                        'name' => 'LLMs Full Documentation',
                        'mimeType' => 'text/markdown',
                    ],
                ],
            ],
            default => ['ok' => true],
        };

        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ], 200, ['Access-Control-Allow-Origin' => '*']);
    }

    /**
     * Build a structured Markdown representation of a public page for AI agents (Accept: text/markdown).
     */
    public function buildPageMarkdown(string $page = 'home', ?string $baseUrl = null): string
    {
        $baseUrl = rtrim($baseUrl ?: 'https://christcenteredlipa.com', '/');
        $page = strtolower(trim($page, '/')) ?: 'home';

        $header = "# Christ Centered Academy of Lipa City Inc. (CCALCI)\n\n"
            . "> DepEd-Recognized Christian School in Lipa City, Batangas (Kindergarten to Grade 6) • \"We do what we love, we love what we do\" (Luke 2:52)\n\n";

        $body = match ($page) {
            'about' => "## About Our School\n\n"
                . "**Vision**: We, at Christ Centered Academy of Lipa City Inc., aspire to transform the lives of our children, who, like Christ, will have the wisdom to deal with situations and higher learnings; be physically fit to do their work at home, in school, and in the community; be socially adjusted with others; and are God-fearing.\n\n"
                . "**Mission**: To create a loving environment where each individual will develop his/her full potential as a person and thus, be inspired to do all things for God's glory.\n\n"
                . "### Core Values\n"
                . "- **Faith**: Acknowledging Jesus Christ as the center of all learning.\n"
                . "- **Excellence**: Doing our best for God's glory in character and academics.\n"
                . "- **Love**: Accepting and serving one another through time, talents, and resources.\n",
            'programs' => "## Academic Programs (Kindergarten to Grade 6)\n\n"
                . "1. **Kindergarten (Early Childhood Education)**: Foundational literacy, numeracy, motor skills, Christian character formation, and socialization.\n"
                . "2. **Primary Level (Grades 1–3)**: Core DepEd K–12 curriculum in English, Mathematics, Science, Filipino, Araling Panlipunan, MAPEH, Christian Living, and Computer Literacy.\n"
                . "3. **Intermediate Level (Grades 4–6)**: Advanced elementary academics, Robotics & ICT enrichment, servant leadership, and high school readiness.\n",
            'admissions' => "## Admissions & Enrollment Guide\n\n"
                . "### Documentary Requirements\n"
                . "- PSA Birth Certificate\n"
                . "- Official Report Card (DepEd Form 138 / SF9) with Learner Reference Number (LRN)\n"
                . "- Certificate of Good Moral Character\n"
                . "- 2x2 ID Pictures\n\n"
                . "### Payment Options & Discounts\n"
                . "- **Full Payment** or **10-Month Installment Plan** (OSF + Activity Fee upon enrollment, 10 monthly tuition terms).\n"
                . "- **Discounts**: Sibling Discount (20% on Tuition for 2nd child), Early Bird Discount, and Academic Honor Discounts.\n",
            'contact' => "## Contact & Campus Location\n\n"
                . "- **Address**: X5HC+28F, Purok 1, Brgy. Inosluban, Lipa City, 4217 Batangas, Philippines\n"
                . "- **Coordinates**: 13.977559° N, 121.170747° E\n"
                . "- **Telephone**: (043) 404-9927\n"
                . "- **Email**: ccalipainc@gmail.com\n"
                . "- **Office Hours**: Monday – Friday, 7:00 AM – 5:00 PM\n",
            default => "## Institutional Overview\n\n"
                . "Christ Centered Academy of Lipa City Inc. provides holistic Christian education from Kindergarten through Grade 6 in Lipa City, Batangas.\n\n"
                . "### Academic Offerings\n"
                . "- **Kindergarten**: Early Childhood Christian Education\n"
                . "- **Primary Elementary (Grades 1–3)**: Foundational K–12 Academics & Values Formation\n"
                . "- **Intermediate Elementary (Grades 4–6)**: Advanced Elementary & Robotics Enrichment\n\n"
                . "### Contact & Location\n"
                . "- **Address**: X5HC+28F, Purok 1, Brgy. Inosluban, Lipa City, 4217 Batangas\n"
                . "- **Phone**: (043) 404-9927\n"
                . "- **Email**: ccalipainc@gmail.com\n"
                . "- **Office Hours**: Monday – Friday, 7:00 AM – 5:00 PM\n",
        };

        $nav = "\n## Public Navigation Links\n"
            . "- [Home]({$baseUrl}/)\n"
            . "- [About Our School]({$baseUrl}/about)\n"
            . "- [Academic Programs]({$baseUrl}/programs)\n"
            . "- [Admissions & Enrollment]({$baseUrl}/admissions)\n"
            . "- [Announcements]({$baseUrl}/announcements)\n"
            . "- [School Calendar]({$baseUrl}/calendar)\n"
            . "- [Student Handbook]({$baseUrl}/handbook)\n"
            . "- [Contact Us]({$baseUrl}/contact)\n"
            . "- [LLMs Summary]({$baseUrl}/llms.txt)\n"
            . "- [LLMs Full Reference]({$baseUrl}/llms-full.txt)\n"
            . "- [MCP Server Card]({$baseUrl}/.well-known/mcp/server-card.json)\n";

        return $header . $body . $nav;
    }

    /**
     * Build the sitemap XML string according to the Sitemaps.org 0.9 protocol.
     */
    public function buildSitemapXml(?string $baseUrl = null): string
    {
        $defaultDomain = config('app.url') && config('app.url') !== 'http://localhost' 
            ? config('app.url') 
            : 'https://christcenteredlipa.com';

        $baseUrl = rtrim($baseUrl ?: $defaultDomain, '/');

        // Fetch latest dates for intelligent lastmod timestamps
        $latestAnnouncement = null;
        $latestEvent = null;
        $latestCms = null;

        try {
            $latestAnnouncement = Announcement::where('is_published', true)
                ->where('target_audience', 'all')
                ->latest('published_at')
                ->first();
        } catch (\Throwable $e) {}

        try {
            $latestEvent = CalendarEvent::latest('updated_at')->first();
        } catch (\Throwable $e) {}

        try {
            $latestCms = CmsContent::latest('updated_at')->first();
        } catch (\Throwable $e) {}

        $fallbackDate = now()->toDateString();

        $homeDate = max(
            $latestAnnouncement?->published_at ? Carbon::parse($latestAnnouncement->published_at)->toDateString() : '2026-01-01',
            $latestEvent?->updated_at ? Carbon::parse($latestEvent->updated_at)->toDateString() : '2026-01-01',
            $latestCms?->updated_at ? Carbon::parse($latestCms->updated_at)->toDateString() : '2026-01-01'
        );

        $urls = [
            [
                'loc' => $baseUrl . '/',
                'lastmod' => $homeDate !== '2026-01-01' ? $homeDate : $fallbackDate,
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
            [
                'loc' => $baseUrl . '/about',
                'lastmod' => $this->getCmsDate('about', $fallbackDate),
                'changefreq' => 'monthly',
                'priority' => '0.9',
            ],
            [
                'loc' => $baseUrl . '/programs',
                'lastmod' => $this->getCmsDate('programs', $fallbackDate),
                'changefreq' => 'monthly',
                'priority' => '0.9',
            ],
            [
                'loc' => $baseUrl . '/admissions',
                'lastmod' => $this->getCmsDate('admissions', $fallbackDate),
                'changefreq' => 'monthly',
                'priority' => '0.9',
            ],
            [
                'loc' => $baseUrl . '/announcements',
                'lastmod' => $latestAnnouncement?->published_at ? Carbon::parse($latestAnnouncement->published_at)->toDateString() : $fallbackDate,
                'changefreq' => 'daily',
                'priority' => '0.8',
            ],
            [
                'loc' => $baseUrl . '/calendar',
                'lastmod' => $latestEvent?->updated_at ? Carbon::parse($latestEvent->updated_at)->toDateString() : $fallbackDate,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ],
            [
                'loc' => $baseUrl . '/contact',
                'lastmod' => $this->getCmsDate('contact', $fallbackDate),
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ],
            [
                'loc' => $baseUrl . '/handbook',
                'lastmod' => $fallbackDate,
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ],
            [
                'loc' => $baseUrl . '/terms',
                'lastmod' => $fallbackDate,
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ],
            [
                'loc' => $baseUrl . '/privacy',
                'lastmod' => $fallbackDate,
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ],
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
        $xml .= '        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"' . "\n";
        $xml .= '        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">' . "\n";

        foreach ($urls as $item) {
            $xml .= '    <url>' . "\n";
            $xml .= '        <loc>' . htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8') . '</loc>' . "\n";
            $xml .= '        <lastmod>' . htmlspecialchars($item['lastmod'], ENT_XML1, 'UTF-8') . '</lastmod>' . "\n";
            $xml .= '        <changefreq>' . htmlspecialchars($item['changefreq'], ENT_XML1, 'UTF-8') . '</changefreq>' . "\n";
            $xml .= '        <priority>' . htmlspecialchars($item['priority'], ENT_XML1, 'UTF-8') . '</priority>' . "\n";
            $xml .= '    </url>' . "\n";
        }

        $xml .= '</urlset>';

        return $xml;
    }

    /**
     * Generate static sitemap.xml on disk.
     */
    public function generateStaticFile(?string $baseUrl = null): string
    {
        $xml = $this->buildSitemapXml($baseUrl);
        $path = public_path('sitemap.xml');
        file_put_contents($path, $xml);
        return $xml;
    }

    /**
     * Retrieve last updated date for a given CMS page.
     */
    private function getCmsDate(string $page, string $fallback): string
    {
        try {
            $item = CmsContent::where('page', $page)->latest('updated_at')->first();
            return $item?->updated_at ? Carbon::parse($item->updated_at)->toDateString() : $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }
}
