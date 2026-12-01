<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Student;
use App\Models\ParentRecord;
use App\Mail\ParentPasswordResetMail;
use App\Rules\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ForgotPasswordController extends Controller
{
    /**
     * Display the form to request a password reset link.
     */
    public function showLinkRequestForm(Request $request, $portal = null)
    {
        $portal = strtolower($portal ?: $request->query('portal', ''));
        return view('auth.passwords.email', compact('portal'));
    }

    /**
     * Send a reset link to the given user or their parent's SIS Gmail.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'cf-turnstile-response' => [
                Rule::when(!app()->environment('testing') || config('services.turnstile.testing_enabled', false), ['required']),
                new Turnstile,
            ],
        ]);

        $input = trim($request->input('identifier') ?? $request->input('email') ?? '');

        if (empty($input)) {
            return back()->withErrors(['identifier' => 'Please provide your Student ID Number, Institutional Email, or Username.'])->withInput();
        }

        // 1. Locate User by Email, Student ID Number, Name, or LRN
        $user = User::where('email', $input)
            ->orWhere('student_id_number', $input)
            ->orWhere('name', $input)
            ->first();

        // Fallback: Check Student model directly by student_number or lrn
        if (!$user) {
            $student = Student::where('student_number', $input)
                ->orWhere('lrn', $input)
                ->first();
            if ($student && $student->user) {
                $user = $student->user;
            }
        }

        // Fallback: Check ParentRecord by email
        if (!$user) {
            $parentRecord = ParentRecord::where('email', $input)->first();
            if ($parentRecord && $parentRecord->user) {
                $user = $parentRecord->user;
            }
        }

        if (!$user) {
            return back()->withErrors([
                'identifier' => 'No active portal account found matching that ID number or email address.',
            ])->withInput();
        }

        // 2. Resolve Destination Email (For Students: Route to Parent Gmail in SIS)
        $targetEmail = null;
        $recipientName = 'Parent / Guardian';
        $studentName = null;
        $studentNumber = null;

        if ($user->isStudent()) {
            $student = $user->studentProfile ?: Student::where('user_id', $user->id)->first();
            $studentName = $user->name;
            $studentNumber = $user->student_id_number;

            // Strategy 1: Check linked ParentRecord in SIS
            $linkedParent = $student?->parents()->first();
            if ($linkedParent && !empty($linkedParent->email)) {
                $targetEmail = $linkedParent->email;
                $recipientName = $linkedParent->full_name;
            }

            // Strategy 2: Check guardian_email column
            if (!$targetEmail && $student && !empty($student->guardian_email)) {
                $targetEmail = $student->guardian_email;
                $recipientName = $student->guardian_name ?: 'Parent / Guardian';
            }

            // Strategy 3: Check extended family profile JSON
            if (!$targetEmail && $student) {
                $targetEmail = $student->father_profile['email'] 
                    ?? $student->mother_profile['email'] 
                    ?? $student->guardian_profile['email'] 
                    ?? null;
                $recipientName = $student->father_profile['name'] 
                    ?? $student->mother_profile['name'] 
                    ?? $student->guardian_name 
                    ?? 'Parent / Guardian';
            }

            // If still no parent email registered in SIS
            if (!$targetEmail) {
                return back()->withErrors([
                    'identifier' => "No parent or guardian email is currently recorded in the SIS for student {$user->name}. Please visit or contact the Registrar / Secretary's Office to register a guardian email.",
                ])->withInput();
            }
        } else {
            // For parents, teachers, and admins, send directly to their registered email
            $targetEmail = $user->email;
            $recipientName = $user->name;
        }

        // 3. Generate Secure 60-Minute Reset Token
        $rawToken = Str::random(64);
        $resetIdentifier = $user->email ?: $user->student_id_number;

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $resetIdentifier],
            [
                'token'      => Hash::make($rawToken),
                'created_at' => now(),
            ]
        );

        // 4. Dispatch Email via Gmail SMTP
        try {
            Mail::to($targetEmail)->send(
                new ParentPasswordResetMail(
                    $user,
                    $rawToken,
                    $recipientName,
                    $studentName,
                    $studentNumber
                )
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Failed to send password reset email: " . $e->getMessage());
            return back()->withErrors([
                'identifier' => 'We encountered a mail delivery error. Please try again or contact the school administrator.',
            ])->withInput();
        }

        // 5. Mask the email for user privacy (e.g. j****@gmail.com)
        $maskedEmail = $this->maskEmail($targetEmail);

        if ($user->isStudent()) {
            $successMsg = "A secure password reset link has been dispatched to the Parent/Guardian Gmail recorded in the student's SIS file ({$maskedEmail}). Please ask your parent to check their Gmail inbox.";
        } else {
            $successMsg = "A secure password reset link has been dispatched to your registered email address ({$maskedEmail}). Please check your inbox.";
        }

        return back()->with('status', $successMsg);
    }

    /**
     * Mask email address for privacy and security.
     */
    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        $name = $parts[0];
        $domain = $parts[1] ?? 'gmail.com';

        if (strlen($name) <= 2) {
            $maskedName = substr($name, 0, 1) . '***';
        } else {
            $maskedName = substr($name, 0, 2) . str_repeat('*', max(3, strlen($name) - 3)) . substr($name, -1);
        }

        return $maskedName . '@' . $domain;
    }
}
