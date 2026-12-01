<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request and attach enterprise HTTP security headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $publicMarkdownPages = [
            ''                 => 'home',
            '/'                => 'home',
            'about'            => 'about',
            'programs'         => 'programs',
            'admissions'       => 'admissions',
            'announcements'    => 'announcements',
            'calendar'         => 'calendar',
            'contact'          => 'contact',
            'handbook'         => 'handbook',
            'student-handbook' => 'handbook',
            'terms'            => 'terms',
            'privacy'          => 'privacy',
        ];

        $trimmedPath = trim($request->path(), '/');
        $acceptHeader = strtolower((string) $request->header('Accept', ''));
        $formatParam = strtolower((string) $request->query('format', ''));
        $wantsMarkdown = str_contains($acceptHeader, 'text/markdown')
            || str_contains($acceptHeader, 'text/x-markdown')
            || in_array($formatParam, ['markdown', 'md'], true);

        if ($request->isMethodSafe() && $wantsMarkdown && array_key_exists($trimmedPath, $publicMarkdownPages)) {
            $pageSlug = $publicMarkdownPages[$trimmedPath];
            $markdown = app(\App\Http\Controllers\SitemapController::class)
                ->buildPageMarkdown($pageSlug, $request->getSchemeAndHttpHost());

            $response = response($markdown, 200, [
                'Content-Type' => 'text/markdown; charset=utf-8',
            ]);
        } else {
            $response = $next($request);
        }

        // RFC 8288 Link header advertising agent-ready resources (llms.txt, Markdown alternate, MCP Server Card, Sitemap)
        if (array_key_exists($trimmedPath, $publicMarkdownPages) || $trimmedPath === 'llms.txt' || $trimmedPath === 'llms-full.txt') {
            $altMarkdownUri = $trimmedPath === '' ? '/?format=markdown' : '/' . $trimmedPath . '?format=markdown';
            $linkHeader = implode(', ', [
                '</llms.txt>; rel="llms-txt"; type="text/markdown"; title="LLMs Summary"',
                '</llms-full.txt>; rel="alternate"; type="text/markdown"; title="LLMs Full Reference"',
                '<' . $altMarkdownUri . '>; rel="alternate"; type="text/markdown"; title="Markdown Representation"',
                '</.well-known/mcp/server-card.json>; rel="mcp-server-card"; type="application/json"; title="MCP Server Card"',
                '</sitemap.xml>; rel="sitemap"; type="application/xml"',
            ]);
            $response->headers->set('Link', $linkHeader);
            $response->headers->set('Vary', 'Accept');
        }

        // Mitigate Clickjacking by preventing embedding in external iframes
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Prevent MIME-sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Force HTTPS via HTTP Strict Transport Security (HSTS)
        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        // Restrict sensitive referrer information across origins
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Restrict access to device hardware sensors
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // Content Security Policy (CSP) tailored for CCA application requirements
        $csp = "default-src 'self'; " .
               "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com https://connect.facebook.net https://challenges.cloudflare.com; " .
               "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com; " .
               "font-src 'self' https://fonts.gstatic.com data:; " .
               "img-src 'self' data: https: blob:; " .
               "media-src 'self' data: https:; " .
               "frame-src 'self' https://*.facebook.com https://www.google.com https://maps.google.com https://*.google.com https://challenges.cloudflare.com https://*.openstreetmap.org; " .
               "connect-src 'self' https:; " .
               "worker-src 'self'; " .
               "manifest-src 'self'; " .
               "frame-ancestors 'self';";

        $response->headers->set('Content-Security-Policy', $csp);

        // Hide server execution fingerprint
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
