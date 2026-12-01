<?php

namespace App\Console\Commands;

use App\Mail\AccountCredentialsMail;
use App\Mail\DualAccountActivationMail;
use App\Mail\ParentAccountAlreadyActiveMail;
use App\Models\ParentRecord;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PasswordGeneratorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ResendParentCredentialsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cca:resend-parent-credentials
        {--email= : Email address of the parent account}
        {--student= : Student number (e.g. 2026-0001) or ID to resend credentials to their linked guardian}
        {--all : Resend credentials to all active parents}
        {--never-logged-in : Filter parents who have never logged into the system yet}
        {--force-reset : Force generating new temporary password even if parent already activated/logged in}
        {--dual : Force sending DualAccountActivationMail if student is linked}
        {--dry-run : Simulate process without updating passwords or dispatching emails}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate new temporary credentials and email them to parent/guardian accounts';

    /**
     * Aliases for the command.
     *
     * @var array<string>
     */
    protected $aliases = [
        'credentials:resend-parent',
        'parent:resend-credentials',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->option('email');
        $studentInput = $this->option('student');
        $all = $this->option('all');
        $neverLoggedInOnly = (bool) $this->option('never-logged-in');
        $isDryRun = (bool) $this->option('dry-run');
        $forceDual = (bool) $this->option('dual');

        $forceReset = (bool) $this->option('force-reset');

        if ($isDryRun) {
            $this->warn('Running in [DRY-RUN] mode: No database records will be modified and no emails will be sent.');
        }

        // If --never-logged-in is provided without specific target, treat as all unauthenticated parents
        if ($neverLoggedInOnly && !$email && !$studentInput) {
            $all = true;
        }

        // Interactive fallback if no parameters provided
        if (!$email && !$studentInput && !$all) {
            $choice = $this->choice(
                'How would you like to identify the parent?',
                ['By Parent Email', 'By Student Number / ID', 'Parents Who Never Logged In', 'Cancel'],
                0
            );

            if ($choice === 'By Parent Email') {
                $email = $this->ask('Enter the registered Parent Email:');
            } elseif ($choice === 'By Student Number / ID') {
                $studentInput = $this->ask('Enter the Student Number or ID:');
            } elseif ($choice === 'Parents Who Never Logged In') {
                $all = true;
                $neverLoggedInOnly = true;
            } else {
                $this->info('Operation cancelled.');
                return self::SUCCESS;
            }
        }

        // 1. Target specific student's guardian
        if ($studentInput) {
            return $this->handleStudentGuardian($studentInput, $isDryRun, $forceReset);
        }

        // 2. Target specific parent by email
        if ($email) {
            return $this->handleSingleParentByEmail(trim($email), $isDryRun, $forceDual, $forceReset);
        }

        // 3. Target all parents (with optional never-logged-in filter)
        if ($all) {
            return $this->handleAllParents($isDryRun, $forceDual, $neverLoggedInOnly, $forceReset);
        }

        $this->error('No valid parent target specified.');
        return self::FAILURE;
    }

    /**
     * Handle resending credentials to the guardian of a specific student.
     */
    protected function handleStudentGuardian(string $studentInput, bool $isDryRun, bool $forceReset = false): int
    {
        $student = Student::with(['user', 'parents.user'])
            ->where('student_number', $studentInput)
            ->orWhere('id', $studentInput)
            ->first();

        if (!$student) {
            $this->error("Student not found matching: '{$studentInput}'.");
            return self::FAILURE;
        }

        $primaryParent = $student->parents->first();
        $parentEmail = ($primaryParent && !empty($primaryParent->email))
            ? trim($primaryParent->email)
            : trim($student->sis_guardian_email);

        if (empty($parentEmail) || !filter_var($parentEmail, FILTER_VALIDATE_EMAIL)) {
            $this->error("Cannot resend credentials: No valid email address found for Student {$student->full_name}'s guardian.");
            return self::FAILURE;
        }

        $this->info("Found Student: {$student->full_name} ({$student->student_number})");
        $this->info("Guardian Email: {$parentEmail}");

        // Find or create parent record
        $parent = $primaryParent ?: ParentRecord::with('user')->where('email', $parentEmail)->first();
        if (!$parent) {
            if ($isDryRun) {
                $this->line("[DRY-RUN] ParentRecord would be created for: {$parentEmail}");
            } else {
                $parentName = $student->sis_guardian_name ?: 'Parent Guardian';
                $parts = explode(' ', $parentName, 2);
                $parent = ParentRecord::create([
                    'first_name' => $parts[0] ?? 'Parent',
                    'last_name'  => $parts[1] ?? 'Guardian',
                    'email'      => $parentEmail,
                    'phone'      => $student->sis_guardian_phone,
                ]);
            }
        }

        // Find or provision Parent User
        $parentUser = $parent?->user ?: User::where('email', $parentEmail)->first();
        $isAlreadyActive = $parentUser && $parentUser->hasLoggedInFirstTime();

        // Branch B: Parent already logged into the system and set their password
        if ($isAlreadyActive && !$forceReset) {
            $rawToken = Str::random(64);
            if (!$isDryRun) {
                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $parentEmail],
                    [
                        'token'      => Hash::make($rawToken),
                        'created_at' => now(),
                    ]
                );
            }
            $resetUrl = route('password.reset', ['token' => $rawToken, 'email' => $parentEmail]);

            $mailStatus = 'Skipped (Dry Run)';
            if (!$isDryRun) {
                try {
                    Mail::to($parentEmail)->send(new ParentAccountAlreadyActiveMail(
                        $parentUser,
                        $resetUrl,
                        $student,
                        $parent
                    ));
                    $mailStatus = 'Sent Successfully (Reset Link)';
                    if (class_exists(AuditLogger::class)) {
                        AuditLogger::log('CREDENTIALS_RESENT', "Sent password reset recovery link for student {$student->student_number} to active parent {$parentEmail}.");
                    }
                } catch (\Throwable $e) {
                    $mailStatus = 'Failed: ' . $e->getMessage();
                    Log::error("Failed to email reset link to {$parentEmail}: " . $e->getMessage());
                }
            }

            $this->newLine();
            $this->table(
                ['Field', 'Value'],
                [
                    ['Student Name', $student->full_name],
                    ['Student Number / Username', $student->student_number],
                    ['Parent Name', $parentUser?->name ?? ($parent?->full_name ?? 'Parent Guardian')],
                    ['Parent Email / Username', $parentEmail],
                    ['Parent Account Status', 'Active (Already Logged In)'],
                    ['Action Taken', 'Preserved existing password & sent password reset recovery link'],
                    ['Email Dispatch Status', $mailStatus],
                ]
            );

            if (!$isDryRun && str_starts_with($mailStatus, 'Sent Successfully')) {
                $this->info("Password reset recovery email successfully sent to {$parentEmail}.");
            }

            return self::SUCCESS;
        }

        // Branch A: Parent never logged in or forced reset
        $parentPassword = PasswordGeneratorService::generate();
        $isParentNew = false;

        if (!$isDryRun) {
            if ($parentUser) {
                $parentUser->update([
                    'password' => Hash::make($parentPassword),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
            } else {
                $parentUser = User::create([
                    'name' => $parent ? $parent->full_name : ($student->sis_guardian_name ?: 'Parent Guardian'),
                    'first_name' => $parent ? $parent->first_name : 'Parent',
                    'last_name' => $parent ? $parent->last_name : 'Guardian',
                    'email' => $parentEmail,
                    'role' => 'parent',
                    'phone' => $parent?->phone ?: $student->sis_guardian_phone,
                    'password' => Hash::make($parentPassword),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
                $isParentNew = true;
            }

            if ($parent && $parentUser && $parent->user_id !== $parentUser->id) {
                $parent->user_id = $parentUser->id;
                $parent->save();
            }

            if ($parent) {
                $rel = ($primaryParent && !empty($primaryParent->pivot?->relationship))
                    ? $primaryParent->pivot->relationship
                    : ($student->sis_guardian_relationship ?: 'Guardian');
                $parent->students()->syncWithoutDetaching([$student->id => ['relationship' => $rel]]);
            }
        }

        // Student User & Password
        $studentUser = $student->user;
        $studentAlreadyActive = $studentUser && $studentUser->hasLoggedInFirstTime();

        if ($studentAlreadyActive && !$forceReset) {
            $studentPassword = null;
        } else {
            $studentPassword = PasswordGeneratorService::generate();

            if (!$isDryRun) {
                if ($studentUser) {
                    $studentUser->update([
                        'student_id_number' => $student->student_number,
                        'password' => Hash::make($studentPassword),
                        'must_change_password' => true,
                        'is_active' => true,
                    ]);
                } else {
                    $studentUser = User::updateOrCreate(
                        ['student_id_number' => $student->student_number],
                        [
                            'name' => $student->full_name,
                            'first_name' => $student->first_name,
                            'last_name' => $student->last_name,
                            'role' => 'student',
                            'email' => null,
                            'password' => Hash::make($studentPassword),
                            'must_change_password' => true,
                            'is_active' => true,
                        ]
                    );
                    $student->user_id = $studentUser->id;
                }

                $student->credentials_sent_at = now();
                $student->save();
            }
        }

        // Dispatch Email
        $mailStatus = 'Skipped (Dry Run)';
        if (!$isDryRun) {
            try {
                Mail::to($parentEmail)->send(new DualAccountActivationMail(
                    $student,
                    $studentUser,
                    $studentPassword,
                    $parent ?: new ParentRecord(['first_name' => 'Parent', 'last_name' => 'Guardian', 'email' => $parentEmail]),
                    $parentUser,
                    $parentPassword,
                    $isParentNew
                ));
                $mailStatus = 'Sent Successfully';

                if (class_exists(AuditLogger::class)) {
                    AuditLogger::log('CREDENTIALS_RESENT', "Resent dual portal credentials for student {$student->student_number} to parent {$parentEmail}.");
                }
            } catch (\Throwable $e) {
                $mailStatus = 'Failed: ' . $e->getMessage();
                Log::error("Failed to email dual credentials to {$parentEmail}: " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->table(
            ['Field', 'Value'],
            [
                ['Student Name', $student->full_name],
                ['Student Number / Username', $student->student_number],
                ['Student New Temp Password', $isDryRun ? '[SIMULATED]' : $studentPassword],
                ['Parent Name', $parentUser?->name ?? 'Parent Guardian'],
                ['Parent Email / Username', $parentEmail],
                ['Parent New Temp Password', $isDryRun ? '[SIMULATED]' : $parentPassword],
                ['Email Dispatch Status', $mailStatus],
            ]
        );

        if (!$isDryRun && $mailStatus === 'Sent Successfully') {
            $this->info("Dual login credentials successfully emailed to {$parentEmail}.");
        }

        return self::SUCCESS;
    }

    /**
     * Handle resending credentials to a single parent by email.
     */
    protected function handleSingleParentByEmail(string $email, bool $isDryRun, bool $forceDual, bool $forceReset = false): int
    {
        $parentUser = User::where('role', 'parent')->where('email', $email)->first();
        $parentRecord = ParentRecord::with('students.user')->where('email', $email)->first();

        if (!$parentUser && !$parentRecord) {
            $this->error("No parent account or record found for email: '{$email}'.");
            return self::FAILURE;
        }

        $userName = $parentUser?->name ?: $parentRecord?->full_name;
        $linkedStudent = $parentRecord?->students->first();
        $isAlreadyActive = $parentUser && $parentUser->hasLoggedInFirstTime();

        // Branch B: Parent already logged into the system and set their password
        if ($isAlreadyActive && !$forceReset) {
            $rawToken = Str::random(64);
            if (!$isDryRun) {
                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $email],
                    [
                        'token'      => Hash::make($rawToken),
                        'created_at' => now(),
                    ]
                );
            }
            $resetUrl = route('password.reset', ['token' => $rawToken, 'email' => $email]);

            $mailStatus = 'Skipped (Dry Run)';
            if (!$isDryRun) {
                try {
                    Mail::to($email)->send(new ParentAccountAlreadyActiveMail(
                        $parentUser,
                        $resetUrl,
                        $linkedStudent,
                        $parentRecord
                    ));
                    $mailStatus = 'Sent Successfully (Reset Link)';
                    if (class_exists(AuditLogger::class)) {
                        AuditLogger::log('CREDENTIALS_RESENT', "Sent password reset recovery link to active parent {$email}.");
                    }
                } catch (\Throwable $e) {
                    $mailStatus = 'Failed: ' . $e->getMessage();
                    Log::error("Failed to email reset link to {$email}: " . $e->getMessage());
                }
            }

            $this->newLine();
            $this->table(
                ['Field', 'Value'],
                [
                    ['Parent Name', $userName],
                    ['Parent Email', $email],
                    ['Account Status', 'Active (Already Logged In)'],
                    ['Action', 'Preserved existing password & dispatched password reset link'],
                    ['Linked Student', $linkedStudent ? "{$linkedStudent->full_name} ({$linkedStudent->student_number})" : 'None'],
                    ['Email Dispatch Status', $mailStatus],
                ]
            );

            if (!$isDryRun && str_starts_with($mailStatus, 'Sent Successfully')) {
                $this->info("Password reset and account recovery email successfully sent to {$email}.");
            }

            return self::SUCCESS;
        }

        // Branch A: Parent never logged in or forced reset
        $parentPassword = PasswordGeneratorService::generate();

        if (!$isDryRun) {
            if ($parentUser) {
                $parentUser->update([
                    'password' => Hash::make($parentPassword),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
            } else {
                $parentUser = User::create([
                    'name' => $parentRecord->full_name,
                    'first_name' => $parentRecord->first_name,
                    'last_name' => $parentRecord->last_name,
                    'email' => $email,
                    'role' => 'parent',
                    'phone' => $parentRecord->phone,
                    'password' => Hash::make($parentPassword),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
                $parentRecord->user_id = $parentUser->id;
                $parentRecord->save();
            }
        }

        $mailStatus = 'Skipped (Dry Run)';
        if (!$isDryRun) {
            try {
                if ($linkedStudent && ($forceDual || $linkedStudent->user)) {
                    $studentUser = $linkedStudent->user;
                    $studentAlreadyActive = $studentUser && $studentUser->hasLoggedInFirstTime();

                    if ($studentAlreadyActive && !$forceReset) {
                        $studentPassword = null;
                    } else {
                        $studentPassword = PasswordGeneratorService::generate();
                        if ($studentUser) {
                            $studentUser->update([
                                'password' => Hash::make($studentPassword),
                                'must_change_password' => true,
                            ]);
                        }
                    }

                    Mail::to($email)->send(new DualAccountActivationMail(
                        $linkedStudent,
                        $studentUser ?: new User(['name' => $linkedStudent->full_name, 'student_id_number' => $linkedStudent->student_number]),
                        $studentPassword,
                        $parentRecord,
                        $parentUser,
                        $parentPassword,
                        false
                    ));
                } else {
                    Mail::to($email)->send(new AccountCredentialsMail(
                        $parentUser,
                        $parentPassword,
                        $userName,
                        $linkedStudent?->full_name,
                        $linkedStudent?->student_number
                    ));
                }

                $mailStatus = 'Sent Successfully';

                if (class_exists(AuditLogger::class)) {
                    AuditLogger::log('CREDENTIALS_RESENT', "Resent parent portal credentials to {$email}.");
                }
            } catch (\Throwable $e) {
                $mailStatus = 'Failed: ' . $e->getMessage();
                Log::error("Failed to email credentials to {$email}: " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->table(
            ['Field', 'Value'],
            [
                ['Parent Name', $userName],
                ['Parent Email', $email],
                ['New Temp Password', $isDryRun ? '[SIMULATED]' : $parentPassword],
                ['Linked Student', $linkedStudent ? "{$linkedStudent->full_name} ({$linkedStudent->student_number})" : 'None'],
                ['Email Dispatch Status', $mailStatus],
            ]
        );

        if (!$isDryRun && $mailStatus === 'Sent Successfully') {
            $this->info("Credentials successfully generated and emailed to {$email}.");
        }

        return self::SUCCESS;
    }

    /**
     * Handle bulk resending to active parents (with optional filter for parents who never logged in).
     */
    protected function handleAllParents(bool $isDryRun, bool $forceDual, bool $neverLoggedInOnly = false, bool $forceReset = false): int
    {
        $query = User::where('role', 'parent')->whereNotNull('email')->where('is_active', true);

        if ($neverLoggedInOnly) {
            $query->where(function ($q) {
                $q->whereNull('last_seen_at')
                  ->orWhere('must_change_password', true);
            });
        }

        $parentUsers = $query->get();

        if ($parentUsers->isEmpty()) {
            $desc = $neverLoggedInOnly ? 'parents who have never logged into the system' : 'active parent user accounts';
            $this->warn("No {$desc} found.");
            return self::SUCCESS;
        }

        $label = $neverLoggedInOnly ? 'unauthenticated parent accounts (never logged in)' : 'active parent accounts';
        $this->info("Found {$parentUsers->count()} {$label}.");

        if (!$isDryRun && !$this->confirm("Are you sure you want to process credentials dispatch for {$parentUsers->count()} parents?")) {
            $this->info('Bulk resend operation aborted.');
            return self::SUCCESS;
        }

        $successCount = 0;
        $failCount = 0;
        $rows = [];

        foreach ($parentUsers as $parentUser) {
            $parentRecord = ParentRecord::with('students.user')->where('email', $parentUser->email)->first();
            $linkedStudent = $parentRecord?->students->first();
            $isAlreadyActive = $parentUser->hasLoggedInFirstTime();

            if ($isAlreadyActive && !$forceReset) {
                $rawToken = Str::random(64);
                if (!$isDryRun) {
                    DB::table('password_reset_tokens')->updateOrInsert(
                        ['email' => $parentUser->email],
                        [
                            'token'      => Hash::make($rawToken),
                            'created_at' => now(),
                        ]
                    );
                    $resetUrl = route('password.reset', ['token' => $rawToken, 'email' => $parentUser->email]);
                    try {
                        Mail::to($parentUser->email)->send(new ParentAccountAlreadyActiveMail(
                            $parentUser,
                            $resetUrl,
                            $linkedStudent,
                            $parentRecord
                        ));
                        $successCount++;
                        $rows[] = [$parentUser->name, $parentUser->email, 'Reset Link Sent (Already Active)'];
                    } catch (\Throwable $e) {
                        $failCount++;
                        $rows[] = [$parentUser->name, $parentUser->email, 'Failed: ' . $e->getMessage()];
                    }
                } else {
                    $rows[] = [$parentUser->name, $parentUser->email, 'Simulated (Reset Link)'];
                }
            } else {
                $newPassword = PasswordGeneratorService::generate();
                if (!$isDryRun) {
                    $parentUser->update([
                        'password' => Hash::make($newPassword),
                        'must_change_password' => true,
                    ]);

                    try {
                        Mail::to($parentUser->email)->send(new AccountCredentialsMail(
                            $parentUser,
                            $newPassword,
                            $parentUser->name,
                            $linkedStudent?->full_name,
                            $linkedStudent?->student_number
                        ));
                        $successCount++;
                        $rows[] = [$parentUser->name, $parentUser->email, 'Temp Pass Sent'];
                    } catch (\Throwable $e) {
                        $failCount++;
                        $rows[] = [$parentUser->name, $parentUser->email, 'Failed: ' . $e->getMessage()];
                    }
                } else {
                    $rows[] = [$parentUser->name, $parentUser->email, 'Simulated (Temp Pass)'];
                }
            }
        }

        $this->table(['Parent Name', 'Email', 'Status'], $rows);

        if (!$isDryRun) {
            $this->info("Bulk credentials dispatch complete: {$successCount} sent, {$failCount} failed.");
        }

        return self::SUCCESS;
    }
}
