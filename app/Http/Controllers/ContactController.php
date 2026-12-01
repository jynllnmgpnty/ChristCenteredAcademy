<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Rules\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
            'cf-turnstile-response' => [
                Rule::when(!app()->environment('testing') || config('services.turnstile.testing_enabled', false), ['required']),
                new Turnstile,
            ],
        ]);

        Contact::create([
            'name'    => $validated['name'],
            'email'   => $validated['email'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
        ]);

        return back()->with('success', 'Your message has been sent successfully! We will get back to you soon.');
    }
}
