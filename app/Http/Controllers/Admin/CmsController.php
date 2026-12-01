<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsContent;
use Database\Seeders\CmsContentSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CmsController extends Controller
{
    private const PAGES = ['general', 'home', 'about', 'programs', 'admissions', 'contact', 'announcements'];

    public function index(Request $request)
    {
        $activePage = $request->query('page', 'general');

        if (!in_array($activePage, self::PAGES)) {
            $activePage = 'general';
        }

        // Auto-seed missing keys so that fresh cloud deployments (such as Render)
        // automatically display all CMS features and tabs without requiring `php artisan db:seed`
        $defaultList = CmsContentSeeder::getDefaults();
        $existingKeys = CmsContent::pluck('key')->flip();
        $missingCount = 0;

        foreach ($defaultList as $defaultItem) {
            if (!isset($existingKeys[$defaultItem['key']])) {
                CmsContent::create($defaultItem);
                $missingCount++;
            }
        }

        if ($missingCount > 0) {
            foreach (self::PAGES as $page) {
                Cache::forget("cms.page.{$page}");
            }
        }

        $items = CmsContent::where('page', $activePage)
            ->orderBy('sort_order')
            ->get();

        $pageCounts = CmsContent::selectRaw('page, count(*) as count')
            ->groupBy('page')
            ->pluck('count', 'page')
            ->toArray();

        // Baseline seeded defaults dictionary
        $defaults = collect($defaultList)
            ->pluck('value', 'key')
            ->toArray();

        return view('admin.cms.index', compact('items', 'activePage', 'pageCounts', 'defaults'));
    }

    public function update(Request $request)
    {
        $activePage = $request->query('page', 'general');

        $request->validate([
            'content'   => ['required', 'array'],
            'content.*' => ['nullable', 'string', 'max:10000'],
            'images'    => ['nullable', 'array'],
            'images.*'  => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4096'],
        ]);

        $updatedKeys = [];

        // 1. Update text/textarea/url fields
        foreach ($request->input('content', []) as $key => $value) {
            $item = CmsContent::where('key', $key)->first();
            if ($item && (string)$item->value !== (string)$value) {
                $item->update(['value' => $value]);
                Cache::forget("cms.{$key}");
                $updatedKeys[] = $key;
            }
        }

        // 2. Handle image uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $key => $file) {
                if ($file && $file->isValid()) {
                    $item = CmsContent::where('key', $key)->first();

                    // Cleanup old image file if it exists and is strictly within uploads/images
                    if ($item && $item->value && is_string($item->value)) {
                        $cleanVal = ltrim(str_replace('\\', '/', $item->value), '/');
                        if (str_starts_with($cleanVal, 'uploads/images/')) {
                            $targetPath = public_path($cleanVal);
                            $publicRoot = realpath(public_path('uploads/images'));
                            $realTarget = realpath($targetPath);
                            if ($publicRoot && $realTarget && str_starts_with($realTarget, $publicRoot) && is_file($realTarget)) {
                                @unlink($realTarget);
                            }
                        }
                    }

                    // Create clean file name
                    $cleanKey = str_replace('.', '_', $key);
                    $fileName = $cleanKey . '_' . time() . '.' . $file->getClientOriginalExtension();
                    
                    // Move to public/uploads/images directory
                    $file->move(public_path('uploads/images'), $fileName);
                    
                    $dbPath = 'uploads/images/' . $fileName;
                    
                    // Update database
                    CmsContent::where('key', $key)->update(['value' => $dbPath]);
                    Cache::forget("cms.{$key}");
                    $updatedKeys[] = $key;
                }
            }
        }

        // Clear page-level cache
        foreach (self::PAGES as $page) {
            Cache::forget("cms.page.{$page}");
        }

        // Record Audit Log
        if (!empty($updatedKeys)) {
            \App\Services\AuditLogger::log(
                'CMS_UPDATE',
                'Updated CMS content for page: ' . strtoupper($activePage) . ' (' . count($updatedKeys) . ' fields modified)',
                ['modified_keys' => $updatedKeys, 'page' => $activePage]
            );
        }

        // Refresh static sitemap for search crawlers
        try {
            app(\App\Http\Controllers\SitemapController::class)->generateStaticFile();
        } catch (\Throwable $e) {}

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => count($updatedKeys) > 0 ? count($updatedKeys) . ' field(s) saved successfully.' : 'No changes detected.',
                'updated_keys' => $updatedKeys,
            ]);
        }

        return redirect()
            ->route('admin.cms.index', ['page' => $activePage])
            ->with('success', 'Page content updated successfully.');
    }

    /**
     * Clear all CMS cache entries on demand.
     */
    public function clearCache(Request $request)
    {
        // Re-sync any missing default keys on cache flush as well
        $defaultList = CmsContentSeeder::getDefaults();
        $existingKeys = CmsContent::pluck('key')->flip();
        foreach ($defaultList as $defaultItem) {
            if (!isset($existingKeys[$defaultItem['key']])) {
                CmsContent::create($defaultItem);
            }
        }

        foreach (self::PAGES as $page) {
            Cache::forget("cms.page.{$page}");
        }

        $allKeys = CmsContent::pluck('key');
        foreach ($allKeys as $key) {
            Cache::forget("cms.{$key}");
        }

        \App\Services\AuditLogger::log(
            'CMS_CACHE_CLEAR',
            'Flushed all CMS cache entries manually.'
        );

        // Refresh static sitemap for search crawlers
        try {
            app(\App\Http\Controllers\SitemapController::class)->generateStaticFile();
        } catch (\Throwable $e) {}

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'CMS Cache flushed and fields synchronized successfully.',
            ]);
        }

        return back()->with('success', 'CMS Cache flushed and fields synchronized successfully.');
    }
}
