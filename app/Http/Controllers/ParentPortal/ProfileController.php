<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\ParentRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Display the parent profile and linked children information.
     */
    public function index()
    {
        $user = Auth::user();
        $parent = ParentRecord::with('students')->where('user_id', $user->id)->first();

        return view('parent.profile.index', compact('user', 'parent'));
    }

    /**
     * Update parent profile details and password.
     */
    public function update(Request $request)
    {
        $user = Auth::user();
        $parent = ParentRecord::where('user_id', $user->id)->first();

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'occupation' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'current_password' => 'nullable|required_with:new_password|string',
            'new_password' => 'nullable|string|min:8|confirmed',
        ]);

        if ($request->filled('current_password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'The provided current password does not match our records.']);
            }
            $user->password = Hash::make($request->new_password);
        }

        $user->name = "{$validated['first_name']} {$validated['last_name']}";
        $user->email = $validated['email'];
        $user->save();

        if ($parent) {
            $parent->update([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'occupation' => $validated['occupation'],
                'address' => $validated['address'],
            ]);
        }

        return redirect()->route('parent.profile.index')->with('success', 'Parent profile updated successfully.');
    }
}
