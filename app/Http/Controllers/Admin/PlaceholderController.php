<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PlaceholderController extends Controller
{
    /**
     * Show the placeholder view for a specific feature.
     *
     * @param string $feature The name of the feature (passed via route defaults)
     * @param string $icon The lucide icon to display (passed via route defaults)
     * @param string $description A short description of what the module will do
     */
    public function show(string $feature, string $icon = 'box', string $description = 'This administrative module is currently in development.')
    {
        return view('admin.placeholder', compact('feature', 'icon', 'description'));
    }
}
