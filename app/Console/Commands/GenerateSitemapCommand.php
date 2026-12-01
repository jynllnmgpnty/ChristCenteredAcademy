<?php

namespace App\Console\Commands;

use App\Http\Controllers\SitemapController;
use Illuminate\Console\Command;

class GenerateSitemapCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate {--url= : Explicit base URL to use for URLs (e.g. https://ccalipacity.edu.ph)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate static sitemap.xml in the public directory for search engines (Google Search Console)';

    /**
     * Execute the console command.
     */
    public function handle(SitemapController $sitemapController): int
    {
        $defaultUrl = config('app.url') && config('app.url') !== 'http://localhost'
            ? config('app.url')
            : 'https://christcenteredlipa.com';

        $baseUrl = $this->option('url') ?: $defaultUrl;

        $this->info("Generating sitemap.xml with base URL: {$baseUrl}...");

        try {
            $xml = $sitemapController->generateStaticFile($baseUrl);
            $destination = public_path('sitemap.xml');

            $this->info("Sitemap successfully written to {$destination} (" . strlen($xml) . " bytes).");
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("Failed to generate sitemap: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
