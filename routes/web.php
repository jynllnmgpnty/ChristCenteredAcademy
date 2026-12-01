<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\ParentPortal\DashboardController as ParentDashboardController;
use App\Http\Controllers\ParentPortal\GradeController as ParentGradeController;
use App\Http\Controllers\ParentPortal\PaymentController as ParentPaymentController;
use App\Http\Controllers\ParentPortal\DocumentController as ParentDocumentController;
use App\Http\Controllers\ParentPortal\AnnouncementController as ParentAnnouncementController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Search Engine Optimization (SEO), Google Search Console & Agent Readiness (LLMs / MCP)
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SitemapController::class, 'llms'])->name('llms.txt');
Route::get('/llms-full.txt', [SitemapController::class, 'llmsFull'])->name('llms.full');
Route::get('/.well-known/mcp/server-card.json', [SitemapController::class, 'mcpServerCard'])->name('mcp.server-card');
Route::match(['get', 'post'], '/api/mcp', [SitemapController::class, 'mcpEndpoint'])
    ->middleware('throttle:60,1')
    ->name('mcp.endpoint');

// Public Pages
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/programs', [PageController::class, 'programs'])->name('programs');
Route::get('/admissions', [PageController::class, 'admissions'])->name('admissions');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/announcements', [PageController::class, 'announcements'])->name('announcements');
Route::get('/calendar', [PageController::class, 'calendar'])->name('calendar');
Route::get('/handbook', [PageController::class, 'handbook'])->name('handbook');
Route::get('/student-handbook', [PageController::class, 'handbook'])->name('student-handbook');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');

// Contact Form Submission — rate limited
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');

// Chatbot Endpoints (Public) — rate limited
Route::post('/api/chatbot/query', [App\Http\Controllers\ChatbotController::class, 'handle'])
    ->middleware('throttle:chatbot');
Route::post('/api/chat', [App\Http\Controllers\ChatbotController::class, 'handle'])
    ->middleware('throttle:chatbot');
Route::post('/api/chatbot/feedback', [App\Http\Controllers\ChatbotController::class, 'submitFeedback'])
    ->middleware('throttle:chatbot');
Route::post('/api/chatbot/handoff', [App\Http\Controllers\ChatbotController::class, 'handoff'])
    ->middleware('throttle:contact');
Route::post('/api/chatbot/transfer/request', [App\Http\Controllers\ChatbotController::class, 'requestTransfer'])
    ->middleware('throttle:chat-transfer-action');
Route::get('/api/chatbot/transfer/status', [App\Http\Controllers\ChatbotController::class, 'checkTransferStatus'])
    ->middleware('throttle:chat-transfer-poll');
Route::post('/api/chatbot/transfer/cancel', [App\Http\Controllers\ChatbotController::class, 'cancelTransfer'])
    ->middleware('throttle:chat-transfer-action');
Route::post('/api/chatbot/transfer/message', [App\Http\Controllers\ChatbotController::class, 'sendTransferMessage'])
    ->middleware('throttle:chat-transfer-message');

// Development & Administrative Cache / Rate Limit Purge Utility
Route::get('/clear-rate-limit', function () {
    // In production or test environments, strictly require authenticated administrator
    if (!app()->environment('local')) {
        if (!\Illuminate\Support\Facades\Auth::check() || !\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized. Rate limit clearing requires administrative privileges.');
        }
    }

    try {
        // 1. Run artisan cache clear internally
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Cache::flush();
        \Illuminate\Support\Facades\RateLimiter::clearResolvedInstances();

        // 2. Direct filesystem purge for CACHE_STORE=file
        $cacheDataPath = storage_path('framework/cache/data');
        if (\Illuminate\Support\Facades\File::isDirectory($cacheDataPath)) {
            \Illuminate\Support\Facades\File::cleanDirectory($cacheDataPath);
        }

        // 3. Direct table cleanup if database cache is also used
        if (\Illuminate\Support\Facades\Schema::hasTable('cache')) {
            \Illuminate\Support\Facades\DB::table('cache')->truncate();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('cache_locks')) {
            \Illuminate\Support\Facades\DB::table('cache_locks')->truncate();
        }

        if (class_exists(\App\Services\AuditLogger::class) && \Illuminate\Support\Facades\Auth::check()) {
            \App\Services\AuditLogger::log(
                'SECURITY_RATE_LIMIT_CLEARED',
                'Administrator manually cleared rate limit counters and application caches.'
            );
        }
    } catch (\Throwable $e) {}

    return redirect()->route('login')->with('success', 'All rate limits and system caches have been cleared! You can now log in.');
})->name('clear.rate.limit');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login/{portal?}', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');

    // Public Register Redirect (Registrations are strictly managed by Admin)
    Route::get('/register/{portal?}', function () {
        return redirect()->route('admissions')->with('info', 'Student and Parent accounts are provisioned exclusively by the School Registrar upon official enrollment. Please contact the Admissions Office.');
    })->name('register');

    // Forgot Password & Reset Routes (Routes student/parent resets to SIS parent Gmail)
    Route::get('/forgot-password/{portal?}', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:forgot-password');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Auth\ResetPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:reset-password');
});

// Universal Logout Route (Supports GET and POST, safe for double-clicks or session timeouts)
Route::match(['get', 'post'], '/logout', [LoginController::class, 'logout'])->name('logout');

// Session Keep-Alive Endpoint (Called by client-side idle session keeper)
Route::get('/session/keep-alive', function () {
    return response()->json([
        'status' => 'active',
        'timestamp' => now()->timestamp,
    ]);
})->middleware(['auth'])->name('session.keepalive');

// Authenticated Routes (Protected by session authentication and biometric 2FA verification)
Route::middleware(['auth', 'webauthn.verified'])->group(function () {

    // Mandatory / Self-Service Change Password
    Route::get('/change-password', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'showChangePasswordForm'])->name('password.change');
    Route::post('/change-password', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'updatePassword'])->name('password.change.update');

    // User Account Settings & Biometric 2FA Management (Multi-Portal)
    Route::get('/settings', [\App\Http\Controllers\AccountSettingsController::class, 'index'])->name('settings.index');
    Route::delete('/settings/webauthn/{id}', [\App\Http\Controllers\AccountSettingsController::class, 'destroyWebauthn'])->name('settings.webauthn.destroy');
    Route::post('/settings/webauthn/clear', [\App\Http\Controllers\AccountSettingsController::class, 'clearAllWebauthn'])->name('settings.webauthn.clear');

    // Portal-Specific Settings & 2FA Aliases
    Route::get('/teacher/settings', [\App\Http\Controllers\AccountSettingsController::class, 'index'])->middleware('role:teacher')->name('teacher.settings.index');
    Route::get('/student/settings', [\App\Http\Controllers\AccountSettingsController::class, 'index'])->middleware('role:student')->name('student.settings.index');
    Route::get('/parent/settings', [\App\Http\Controllers\AccountSettingsController::class, 'index'])->middleware('role:parent')->name('parent.settings.index');
    Route::get('/admin/account-settings', function () {
        return redirect()->route('admin.settings.index', ['tab' => 'security']);
    })->middleware('role:admin')->name('admin.account-settings.index');
    Route::post('/admin/users/{userId}/reset-2fa', [\App\Http\Controllers\AccountSettingsController::class, 'adminResetUserWebauthn'])->middleware('role:admin')->name('admin.users.reset-2fa');

    // Portal 2-Week New-User Tutorial Popup Dismissal
    Route::post('/portal/onboarding-tutorial/dismiss', [\App\Http\Controllers\PortalOnboardingController::class, 'dismiss'])
        ->middleware('throttle:30,1')
        ->name('portal.onboarding.dismiss');

    // Unified Notifications Center & Real-Time API Endpoints
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/api/notifications/poll', [\App\Http\Controllers\NotificationController::class, 'poll'])
        ->middleware('throttle:30,1')
        ->name('api.notifications.poll');
    Route::post('/api/notifications/{id}/mark-read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('api.notifications.markRead');
    Route::post('/api/notifications/{id}/toggle-read', [\App\Http\Controllers\NotificationController::class, 'toggleRead'])->name('api.notifications.toggleRead');
    Route::post('/api/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('api.notifications.markAllRead');
    
    // Secure Assignment Submission File Download (Authorized Anti-IDOR Object Gateway)
    Route::get('/assignments/submissions/{submission}/download', [\App\Http\Controllers\Student\AssignmentController::class, 'downloadSubmission'])
        ->name('assignments.submission.download');
    Route::post('/api/notifications/clear-read', [\App\Http\Controllers\NotificationController::class, 'clearRead'])->name('api.notifications.clearRead');

    // Web Push (PWA) Phone Notification Subscriptions & Admin Diagnostics
    Route::post('/push-subscriptions', [\App\Http\Controllers\PushSubscriptionController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('push.subscriptions.store');
    Route::delete('/push-subscriptions', [\App\Http\Controllers\PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:30,1')
        ->name('push.subscriptions.destroy');
    Route::post('/admin/test-push', [\App\Http\Controllers\Admin\PushTestController::class, 'sendTestPush'])
        ->middleware(['role:admin', 'throttle:15,1'])
        ->name('admin.push.test');
    // User Management API (Super Admin via StaffController)
    Route::delete('/api/users/{id}', [\App\Http\Controllers\Admin\StaffController::class, 'deleteUser'])
        ->middleware('role:admin')
        ->name('api.users.delete');

    // Unified Direct Messaging System (Watermark Polling, Edit, Unsend, Delete for Me)
    Route::get('/messages/poll', [\App\Http\Controllers\MessageController::class, 'poll'])
        ->middleware('throttle:60,1')
        ->name('messages.poll');

    Route::prefix('messages')->name('messages.')->group(function () {
        Route::patch('/{message}', [\App\Http\Controllers\MessageController::class, 'update'])
            ->middleware('throttle:30,1')
            ->name('update');

        Route::post('/{message}/unsend', [\App\Http\Controllers\MessageController::class, 'unsend'])
            ->middleware('throttle:30,1')
            ->name('unsend');

        Route::post('/{message}/react', [\App\Http\Controllers\MessageController::class, 'toggleReaction'])
            ->middleware('throttle:60,1')
            ->name('react');

        Route::post('/settings/dnd', [\App\Http\Controllers\MessageController::class, 'toggleDnd'])
            ->middleware('throttle:30,1')
            ->name('settings.dnd');

        Route::delete('/{message}/for-me', [\App\Http\Controllers\MessageController::class, 'deleteForMe'])
            ->middleware('throttle:30,1')
            ->name('delete-for-me');

        Route::post('/conversations/{partner}/archive', [\App\Http\Controllers\MessageController::class, 'archiveConversation'])
            ->middleware('throttle:30,1')
            ->name('conversations.archive');

        Route::post('/conversations/{partner}/unarchive', [\App\Http\Controllers\MessageController::class, 'unarchiveConversation'])
            ->middleware('throttle:30,1')
            ->name('conversations.unarchive');

        Route::delete('/conversations/{partner}', [\App\Http\Controllers\MessageController::class, 'deleteConversation'])
            ->middleware('throttle:30,1')
            ->name('conversations.delete');
    });

    // Admin Routes
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/export', [AdminDashboardController::class, 'exportReport'])
            ->middleware(['throttle:exports', 'prevent.concurrent.exports'])
            ->name('dashboard.export');
        Route::patch('/contacts/{contact}/read', [AdminDashboardController::class, 'markAsRead'])->name('contacts.read');
        Route::delete('/contacts/{contact}', [AdminDashboardController::class, 'destroy'])->name('contacts.destroy');
        
        // Student Information System & Directory
        Route::middleware('admin.can:students')->group(function () {
            Route::get('students/import', [\App\Http\Controllers\Admin\StudentController::class, 'showImportForm'])->name('students.import');
            Route::get('students/import/template', [\App\Http\Controllers\Admin\StudentController::class, 'downloadTemplate'])->name('students.import.template');
            Route::post('students/import', [\App\Http\Controllers\Admin\StudentController::class, 'import'])->name('students.import.process');
            Route::get('students/{student}/id-card', [\App\Http\Controllers\Admin\StudentController::class, 'idCard'])->name('students.id-card');
            Route::get('students/{student}/information-sheet', [\App\Http\Controllers\Admin\StudentController::class, 'informationSheet'])->name('students.information-sheet');
            Route::post('students/{student}/id-photo', [\App\Http\Controllers\Admin\StudentController::class, 'uploadIdPhoto'])->name('students.upload-id-photo');
            // Student & Parent Registration Management Hub
            Route::get('registration', [\App\Http\Controllers\Admin\RegistrationHubController::class, 'index'])->name('registration.index');
            Route::post('registration/link', [\App\Http\Controllers\Admin\RegistrationHubController::class, 'linkStudentParent'])->name('registration.link');
            Route::post('registration/unlink', [\App\Http\Controllers\Admin\RegistrationHubController::class, 'unlinkStudentParent'])->name('registration.unlink');
            Route::patch('registration/approve/{student}', [\App\Http\Controllers\Admin\RegistrationHubController::class, 'approveEnrollment'])->name('registration.approve');
            Route::post('registration/activate-dual', [\App\Http\Controllers\Admin\RegistrationHubController::class, 'activateDualCredentials'])->name('registration.activate-dual');
            Route::post('registration/activate-dual-bulk', [\App\Http\Controllers\Admin\RegistrationHubController::class, 'bulkActivateDualCredentials'])->name('registration.activate-dual-bulk');

            Route::get('students/next-number', [\App\Http\Controllers\Admin\StudentController::class, 'getNextStudentNumber'])->name('students.next-number');
            Route::post('students/check-duplicate', [\App\Http\Controllers\Admin\StudentController::class, 'checkDuplicate'])->name('students.check-duplicate');
            Route::post('students/parse-spreadsheet', [\App\Http\Controllers\Admin\StudentController::class, 'parseSpreadsheet'])->name('students.parse-spreadsheet');
            Route::patch('students/{student}/status', [\App\Http\Controllers\Admin\StudentController::class, 'updateStatus'])->name('students.update-status');

            Route::resource('students', \App\Http\Controllers\Admin\StudentController::class);
            Route::post('parents/bulk-resend', [\App\Http\Controllers\Admin\ParentController::class, 'bulkResendCredentials'])->name('parents.bulk-resend');
            Route::post('parents/{parent}/resend-credentials', [\App\Http\Controllers\Admin\ParentController::class, 'resendCredentials'])->name('parents.resend-credentials');
            Route::resource('parents', \App\Http\Controllers\Admin\ParentController::class);
        });

        // Staff Management (Super Admin & Staff Managers only)
        Route::middleware('admin.can:staff')->group(function () {
            Route::get('staff/{staff}/id-card', [\App\Http\Controllers\Admin\StaffController::class, 'idCard'])->name('staff.id-card');
            Route::post('staff/{staff}/id-photo', [\App\Http\Controllers\Admin\StaffController::class, 'uploadIdPhoto'])->name('staff.upload-id-photo');
            Route::resource('staff', \App\Http\Controllers\Admin\StaffController::class)->except(['show']);
        });

        // Academic Configuration & Management
        Route::middleware('admin.can:academics')->group(function () {
            Route::post('school-years/{schoolYear}/set-active', [\App\Http\Controllers\Admin\SchoolYearController::class, 'setActive'])->name('school-years.set-active');
            Route::resource('school-years', \App\Http\Controllers\Admin\SchoolYearController::class)->except(['show']);
            Route::resource('calendar', \App\Http\Controllers\Admin\CalendarController::class)
                ->parameters(['calendar' => 'calendar'])
                ->except(['show']);

            // Unified Curriculum, Teaching Load & Timetable Hub
            Route::prefix('curriculum')->name('curriculum.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\CurriculumHubController::class, 'index'])->name('index');
                Route::post('/quick-setup', [\App\Http\Controllers\Admin\CurriculumHubController::class, 'quickSetup'])->name('quick-setup');
                Route::post('/assign-teacher', [\App\Http\Controllers\Admin\CurriculumHubController::class, 'assignTeacher'])->name('assign-teacher');
                Route::post('/store-schedule', [\App\Http\Controllers\Admin\CurriculumHubController::class, 'storeScheduleSlot'])->name('store-schedule');
                Route::post('/copy-year', [\App\Http\Controllers\Admin\CurriculumHubController::class, 'copyFromSchoolYear'])->name('copy-year');
            });

            Route::resource('subjects', \App\Http\Controllers\Admin\SubjectController::class)->except(['show']);
            Route::get('grade-levels', [\App\Http\Controllers\Admin\GradeLevelController::class, 'index'])->name('grade-levels.index');
            Route::get('grade-levels/{gradeLevel}', [\App\Http\Controllers\Admin\GradeLevelController::class, 'show'])->name('grade-levels.show');
            Route::resource('assignments', \App\Http\Controllers\Admin\SubjectAssignmentController::class)->except(['show']);
            Route::resource('schedules', \App\Http\Controllers\Admin\ClassScheduleController::class);
            Route::post('rooms/{room}/toggle-shared', [\App\Http\Controllers\Admin\RoomController::class, 'toggleShared'])->name('rooms.toggle-shared');
            Route::resource('rooms', \App\Http\Controllers\Admin\RoomController::class)->except(['create', 'show', 'edit']);
            Route::get('/enrollment-tracking', [\App\Http\Controllers\Admin\EnrollmentTrackingController::class, 'index'])->name('enrollment-tracking.index');
            Route::get('/report-cards', [\App\Http\Controllers\Admin\ReportCardDashboardController::class, 'index'])->name('report-cards.index');
        });

        // Financial Management & Billing (Secretary, Finance Officer, Super Admin)
        Route::middleware('admin.can:finance')->group(function () {
            Route::post('fees/batch-assess', [\App\Http\Controllers\Admin\FeeController::class, 'batchAssess'])->name('fees.batchAssess');
            Route::patch('fees/{fee}/restore', [\App\Http\Controllers\Admin\FeeController::class, 'restore'])->name('fees.restore');
            Route::resource('fees', \App\Http\Controllers\Admin\FeeController::class)->except(['show']);
            Route::resource('payments', \App\Http\Controllers\Admin\PaymentController::class);
            Route::get('/billing', [\App\Http\Controllers\Admin\BillingController::class, 'index'])->name('billing.index');
            Route::get('/billing/historical-import', [\App\Http\Controllers\Admin\HistoricalFinancialImportController::class, 'create'])->name('billing.historical-import');
            Route::post('/billing/historical-import', [\App\Http\Controllers\Admin\HistoricalFinancialImportController::class, 'process'])->name('billing.historical-import.process');

            // Discount Policies Management
            Route::post('discounts/validate-code', [\App\Http\Controllers\Admin\DiscountController::class, 'validateCode'])->name('discounts.validate-code');
            Route::get('discounts/available-policies', [\App\Http\Controllers\Admin\DiscountController::class, 'availablePolicies'])->name('discounts.available-policies');
            Route::resource('discounts', \App\Http\Controllers\Admin\DiscountController::class)->except(['show']);
            Route::post('students/{student}/apply-discount', [\App\Http\Controllers\Admin\DiscountController::class, 'applyToStudent'])->name('students.apply-discount');
            Route::delete('student-discounts/{studentDiscount}', [\App\Http\Controllers\Admin\DiscountController::class, 'removeStudentDiscount'])->name('student-discounts.destroy');

            // Installment Policies Configuration
            Route::resource('installment-policies', \App\Http\Controllers\Admin\InstallmentPolicyController::class)->except(['show']);

            // Pupil's Accounting File (Official Directory & Printable Form)
            Route::get('/billing/accounting-files', [\App\Http\Controllers\Admin\BillingController::class, 'accountingFiles'])->name('billing.accounting-files');
            Route::get('students/{student}/accounting-file', [\App\Http\Controllers\Admin\BillingController::class, 'showAccountingFile'])->name('students.accounting-file');
            Route::get('billing/students/{student}/accounting-file', [\App\Http\Controllers\Admin\BillingController::class, 'showAccountingFile'])->name('billing.accounting-file');

            // Cashier Daily Closing & Reconciliation
            Route::prefix('cashier')->name('cashier.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\CashierClosingController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Admin\CashierClosingController::class, 'create'])->name('create');
                Route::post('/', [\App\Http\Controllers\Admin\CashierClosingController::class, 'store'])->name('store');
                Route::get('/{cashierClosing}', [\App\Http\Controllers\Admin\CashierClosingController::class, 'show'])->name('show');
                Route::post('/{cashierClosing}/approve', [\App\Http\Controllers\Admin\CashierClosingController::class, 'approve'])->name('approve');
            });
        });

        // Official Document Requests (Secretary, Registrar, Super Admin)
        Route::middleware('admin.can:documents')->group(function () {
            Route::match(['put', 'post'], 'documents/payment-channels', [\App\Http\Controllers\Admin\DocumentRequestController::class, 'updatePaymentChannels'])->name('documents.payment-channels.update');
            Route::post('documents/types', [\App\Http\Controllers\Admin\DocumentRequestController::class, 'storeDocumentType'])->name('documents.types.store');
            Route::put('documents/types/{documentType}', [\App\Http\Controllers\Admin\DocumentRequestController::class, 'updateDocumentType'])->name('documents.types.update');
            Route::delete('documents/types/{documentType}', [\App\Http\Controllers\Admin\DocumentRequestController::class, 'destroyDocumentType'])->name('documents.types.destroy');
            Route::post('documents/retrain-ml', [\App\Http\Controllers\Admin\DocumentRequestController::class, 'retrainRubixModel'])->name('documents.retrain-ml');
            Route::resource('documents', \App\Http\Controllers\Admin\DocumentRequestController::class)->except(['create', 'store']);
        });

        // Communication, CMS & Announcements
        Route::middleware('admin.can:communication')->group(function () {
            Route::resource('announcements', \App\Http\Controllers\Admin\AnnouncementController::class)->except(['show']);
            Route::get('/cms', [\App\Http\Controllers\Admin\CmsController::class, 'index'])->name('cms.index');
            Route::put('/cms', [\App\Http\Controllers\Admin\CmsController::class, 'update'])->name('cms.update');
            Route::post('/cms/clear-cache', [\App\Http\Controllers\Admin\CmsController::class, 'clearCache'])->name('cms.clearCache');
            Route::get('/reminders', [\App\Http\Controllers\Admin\ReminderController::class, 'index'])->name('reminders.index');
            Route::get('/reminders/search-students', [\App\Http\Controllers\Admin\ReminderController::class, 'searchStudents'])->name('reminders.searchStudents');
            Route::post('/reminders/settings', [\App\Http\Controllers\Admin\ReminderController::class, 'saveSettings'])->name('reminders.settings');
            Route::post('/reminders/dispatch', [\App\Http\Controllers\Admin\ReminderController::class, 'triggerDispatch'])->name('reminders.dispatch');
            Route::post('/reminders/dispatch-student', [\App\Http\Controllers\Admin\ReminderController::class, 'dispatchStudent'])->name('reminders.dispatchStudent');
            Route::get('/messages', [\App\Http\Controllers\Admin\PlaceholderController::class, 'show'])
                ->defaults('feature', 'Direct Messages')
                ->defaults('icon', 'message-square')
                ->defaults('description', 'Communicate securely with teachers, students, and parents.')
                ->name('messages.index');
            Route::get('/feedback', [\App\Http\Controllers\Admin\FeedbackController::class, 'index'])->name('feedback.index');
            Route::put('/feedback/{feedback}', [\App\Http\Controllers\Admin\FeedbackController::class, 'update'])->name('feedback.update');
            Route::patch('/contacts/{contact}/read', [AdminDashboardController::class, 'markAsRead'])->name('contacts.read');
            Route::delete('/contacts/{contact}', [AdminDashboardController::class, 'destroy'])->name('contacts.destroy');
        });

        // Reports & Analytics
        Route::middleware('admin.can:analytics')->group(function () {
            Route::get('/analytics', [\App\Http\Controllers\Admin\AnalyticsDashboardController::class, 'index'])->name('analytics.index');
            Route::post('/analytics/prescriptive/ai-brief', [\App\Http\Controllers\Admin\AnalyticsDashboardController::class, 'generateAiBrief'])
                ->middleware('throttle:10,1')
                ->name('analytics.prescriptive.ai-brief');
            Route::get('/analytics/export', [\App\Http\Controllers\Admin\AnalyticsDashboardController::class, 'exportCsv'])->name('analytics.export');
            Route::get('/analytics/population', [\App\Http\Controllers\Admin\PopulationAnalyticsController::class, 'index'])->name('analytics.population');
            Route::get('/analytics/financial', [\App\Http\Controllers\Admin\FinancialAnalyticsController::class, 'index'])->name('analytics.financial');
            Route::get('/analytics/sentiment', [\App\Http\Controllers\Admin\SentimentAnalyticsController::class, 'index'])->name('analytics.sentiment');
            Route::get('/analytics/sentiment/export', [\App\Http\Controllers\Admin\SentimentAnalyticsController::class, 'exportCsv'])->name('analytics.sentiment.export');
            Route::get('/analytics/room-expansion', [\App\Http\Controllers\Admin\RoomExpansionAnalyticsController::class, 'index'])->name('analytics.room-expansion');
            Route::get('/analytics/enrollment-history', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'index'])->name('analytics.enrollment-history');
            Route::post('/analytics/enrollment-history', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'store'])->name('analytics.enrollment-history.store');
            Route::post('/analytics/enrollment-history/import', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'import'])->name('analytics.enrollment-history.import');
            Route::get('/analytics/enrollment-history/export', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'export'])->name('analytics.enrollment-history.export');
            Route::post('/analytics/enrollment-history/train', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'train'])->name('analytics.enrollment-history.train');
            Route::post('/analytics/enrollment-history/snapshot', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'snapshot'])->name('analytics.enrollment-history.snapshot');
            Route::post('/analytics/enrollment-history/models/{analyticsModel}/activate', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'activate'])->name('analytics.enrollment-history.activate');
            Route::delete('/analytics/enrollment-history/models/{analyticsModel}', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'destroyModel'])->name('analytics.enrollment-history.models.destroy');
            Route::delete('/analytics/enrollment-history/bulk-destroy', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'bulkDestroy'])->name('analytics.enrollment-history.bulk-destroy');
            Route::delete('/analytics/enrollment-history/{enrollmentHistory}', [\App\Http\Controllers\Admin\EnrollmentHistoryController::class, 'destroy'])->name('analytics.enrollment-history.destroy');
            Route::post('/analytics/room-expansion/simulate', [\App\Http\Controllers\Admin\RoomExpansionAnalyticsController::class, 'simulate'])->name('analytics.room-expansion.simulate');
            Route::post('/analytics/room-expansion/rooms', [\App\Http\Controllers\Admin\RoomExpansionAnalyticsController::class, 'storeRoom'])->name('analytics.room-expansion.rooms.store');
            Route::put('/analytics/room-expansion/rooms/{classroom}', [\App\Http\Controllers\Admin\RoomExpansionAnalyticsController::class, 'updateRoom'])->name('analytics.room-expansion.rooms.update');
            Route::delete('/analytics/room-expansion/rooms/{classroom}', [\App\Http\Controllers\Admin\RoomExpansionAnalyticsController::class, 'destroyRoom'])->name('analytics.room-expansion.rooms.destroy');
            Route::get('/analytics/room-expansion/proposal', [\App\Http\Controllers\Admin\RoomExpansionAnalyticsController::class, 'exportProposal'])->name('analytics.room-expansion.proposal');
            Route::get('/analytics/document-requests', [\App\Http\Controllers\Admin\DocumentAnalyticsController::class, 'index'])->name('analytics.document-requests');
            Route::get('/analytics/document-requests/export', [\App\Http\Controllers\Admin\DocumentAnalyticsController::class, 'exportCsv'])->name('analytics.document-requests.export');
            Route::post('/analytics/document-requests/train', [\App\Http\Controllers\Admin\DocumentAnalyticsController::class, 'train'])->name('analytics.document-requests.train');
        });

        // Live Chat Support Listener & Handling (Communication OR System Permission)
        Route::middleware('admin.can:communication,system')->group(function () {
            Route::get('/live-chat/pending', [\App\Http\Controllers\Admin\ChatbotController::class, 'getPendingTransfers'])->name('livechat.pending');
            Route::post('/live-chat/acknowledge', [\App\Http\Controllers\Admin\ChatbotController::class, 'acknowledgeTransfer'])->name('livechat.acknowledge');
            Route::post('/live-chat/message', [\App\Http\Controllers\Admin\ChatbotController::class, 'sendAdminMessage'])->name('livechat.message');
            Route::post('/live-chat/close', [\App\Http\Controllers\Admin\ChatbotController::class, 'closeTransfer'])->name('livechat.close');
        });

        // System, Chatbot & Security Controls
        Route::middleware('admin.can:system')->group(function () {
            Route::get('/chatbot-logs', [\App\Http\Controllers\Admin\ChatbotController::class, 'index'])->name('chatbot.index');
            Route::delete('/chatbot-logs/bulk', [\App\Http\Controllers\Admin\ChatbotController::class, 'bulkDestroy'])->name('chatbot.bulkDestroy');
            Route::delete('/chatbot-logs/{log}', [\App\Http\Controllers\Admin\ChatbotController::class, 'destroy'])->name('chatbot.destroy');
            Route::get('/audit-trails', [\App\Http\Controllers\Admin\AuditTrailController::class, 'index'])->name('audit-trails.index');
            Route::post('/audit-trails/archive', [\App\Http\Controllers\Admin\AuditTrailController::class, 'archive'])->name('audit-trails.archive');
            Route::get('/audit-trails/archives/{filename}', [\App\Http\Controllers\Admin\AuditTrailController::class, 'downloadArchive'])->name('audit-trails.archives.download');
            Route::delete('/audit-trails/archives/{filename}', [\App\Http\Controllers\Admin\AuditTrailController::class, 'destroyArchive'])->name('audit-trails.archives.destroy');

            // Settings & Disaster Recovery
            Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('settings.index');
            Route::post('/settings/clear-cache', [\App\Http\Controllers\Admin\SettingsController::class, 'clearCache'])->name('settings.clearCache');

            // Backup & Disaster Recovery Operations
            Route::prefix('settings/backups')->name('settings.backups.')->group(function () {
                Route::post('/create', [\App\Http\Controllers\Admin\BackupController::class, 'create'])->name('create');
                Route::get('/{backup}/download', [\App\Http\Controllers\Admin\BackupController::class, 'download'])->name('download');
                Route::post('/upload', [\App\Http\Controllers\Admin\BackupController::class, 'upload'])->name('upload');
                Route::post('/prune', [\App\Http\Controllers\Admin\BackupController::class, 'prune'])->name('prune');
                Route::delete('/{backup}', [\App\Http\Controllers\Admin\BackupController::class, 'destroy'])->name('destroy');
                Route::post('/{backup}/restore', [\App\Http\Controllers\Admin\BackupController::class, 'restore'])->name('restore');
            });
        });

        // Institutional Data Export Center (Multi-Term Archival)
        Route::middleware('admin.can:data_export,system')->prefix('data-export')->name('data-export.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\DataExportController::class, 'index'])->name('index');
            Route::get('/print/{type}', [\App\Http\Controllers\Admin\DataExportController::class, 'printReport'])->name('print');
            Route::get('/students', [\App\Http\Controllers\Admin\DataExportController::class, 'exportStudents'])
                ->middleware(['throttle:exports', 'prevent.concurrent.exports'])->name('students');
            Route::get('/grades', [\App\Http\Controllers\Admin\DataExportController::class, 'exportGrades'])
                ->middleware(['throttle:exports', 'prevent.concurrent.exports'])->name('grades');
            Route::get('/payments', [\App\Http\Controllers\Admin\DataExportController::class, 'exportPayments'])
                ->middleware(['throttle:exports', 'prevent.concurrent.exports'])->name('payments');
            Route::get('/schedules', [\App\Http\Controllers\Admin\DataExportController::class, 'exportSchedules'])
                ->middleware(['throttle:exports', 'prevent.concurrent.exports'])->name('schedules');
            Route::get('/attendance', [\App\Http\Controllers\Admin\DataExportController::class, 'exportAttendance'])
                ->middleware(['throttle:exports', 'prevent.concurrent.exports'])->name('attendance');
        });

        // Reports and Exports — rate limited with specific module permissions & concurrent export locking
        Route::middleware(['throttle:exports', 'prevent.concurrent.exports'])->group(function () {
            Route::get('/reports/students/export', [\App\Http\Controllers\Admin\ReportExportController::class, 'exportStudents'])
                ->middleware('admin.can:students,academics')->name('reports.students.export');
            Route::get('/reports/payments/export', [\App\Http\Controllers\Admin\ReportExportController::class, 'exportPayments'])
                ->middleware('admin.can:finance')->name('reports.payments.export');
            Route::get('/reports/documents/export', [\App\Http\Controllers\Admin\ReportExportController::class, 'exportDocuments'])
                ->middleware('admin.can:documents')->name('reports.documents.export');
            Route::get('/reports/chatbot/export', [\App\Http\Controllers\Admin\ReportExportController::class, 'exportChatbotLogs'])
                ->middleware('admin.can:system')->name('reports.chatbot.export');
            Route::get('/reports/students/{student}/report-card', [\App\Http\Controllers\Admin\ReportPrintController::class, 'printReportCard'])
                ->middleware('admin.can:students,academics')->name('reports.students.print');
            Route::get('/reports/documents/{documentRequest}/print', [\App\Http\Controllers\Admin\ReportPrintController::class, 'printCertificate'])
                ->middleware('admin.can:documents')->name('reports.documents.print');
        });
    });

    // Teacher Routes
    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        Route::get('/', function () { return redirect()->route('teacher.profile.index'); });
        Route::get('/profile', [\App\Http\Controllers\Teacher\ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile', [\App\Http\Controllers\Teacher\ProfileController::class, 'update'])->name('profile.update');
        Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
        
        // Grades
        Route::get('/grades', [\App\Http\Controllers\Teacher\GradeController::class, 'index'])->name('grades.index');
        Route::get('/grades/{assignment}/encode', [\App\Http\Controllers\Teacher\GradeController::class, 'encode'])->name('grades.encode');
        Route::post('/grades/{assignment}/store', [\App\Http\Controllers\Teacher\GradeController::class, 'store'])->name('grades.store');
        Route::post('/grades/{assignment}/class-record', [\App\Http\Controllers\Teacher\GradeController::class, 'saveClassRecord'])->name('grades.saveClassRecord');
        Route::post('/grades/{assignment}/import', [\App\Http\Controllers\Teacher\GradeController::class, 'import'])->name('grades.import');
        Route::get('/grades/{assignment}/export-template', [\App\Http\Controllers\Teacher\GradeController::class, 'exportTemplate'])->name('grades.exportTemplate');

        // Attendance
        Route::get('/attendance', [\App\Http\Controllers\Teacher\AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [\App\Http\Controllers\Teacher\AttendanceController::class, 'store'])->name('attendance.store');

        // Direct Messages (Teacher ↔ Parent)
        Route::get('/messages', [\App\Http\Controllers\Teacher\MessageController::class, 'index'])->name('messages.index');
        Route::post('/messages', [\App\Http\Controllers\Teacher\MessageController::class, 'store'])->name('messages.store');
        Route::get('/messages/poll', [\App\Http\Controllers\Teacher\MessageController::class, 'poll'])
            ->middleware('throttle:30,1')
            ->name('messages.poll');

        // Assignments Management
        Route::resource('assignments', \App\Http\Controllers\Teacher\AssignmentController::class);
        Route::get('/assignments/{assignment}/submissions', [\App\Http\Controllers\Teacher\AssignmentController::class, 'submissions'])->name('assignments.submissions');
        Route::post('/assignments/{assignment}/grade', [\App\Http\Controllers\Teacher\AssignmentController::class, 'gradeSubmission'])->name('assignments.gradeSubmission');
        Route::post('/assignments/{assignment}/status', [\App\Http\Controllers\Teacher\AssignmentController::class, 'updateStatus'])->name('assignments.updateStatus');
        Route::post('/assignments/{assignment}/batch-status', [\App\Http\Controllers\Teacher\AssignmentController::class, 'batchStatus'])->name('assignments.batchStatus');

        // Official Faculty ID Card
        Route::get('/id-card', [TeacherDashboardController::class, 'idCard'])->name('id-card');

        // Teaching Schedule & Timetable
        Route::get('/schedule', [\App\Http\Controllers\Teacher\ScheduleController::class, 'index'])->name('schedule.index');
    });

    // Student Routes
    Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');

        // Official Student ID Card
        Route::get('/id-card', [StudentDashboardController::class, 'idCard'])->name('id-card');
        
        // Grades
        Route::get('/grades', [\App\Http\Controllers\Student\GradeController::class, 'index'])->name('grades.index');

        // Attendance
        Route::get('/attendance', [\App\Http\Controllers\Student\AttendanceController::class, 'index'])->name('attendance.index');

        // Schedule
        Route::get('/schedule', [\App\Http\Controllers\Student\ScheduleController::class, 'index'])->name('schedule.index');

        // Assignments & Classroom Reminders
        Route::get('/assignments', [\App\Http\Controllers\Student\AssignmentController::class, 'index'])->name('assignments.index');
        Route::post('/assignments/{assignment}/submit', [\App\Http\Controllers\Student\AssignmentController::class, 'submit'])->name('assignments.submit');
        Route::post('/assignments/{assignment}/unsubmit', [\App\Http\Controllers\Student\AssignmentController::class, 'unsubmit'])->name('assignments.unsubmit');

        // Announcements (view only)
        Route::get('/announcements', [\App\Http\Controllers\Student\AnnouncementController::class, 'index'])->name('announcements.index');

        // Payments
        Route::get('/payments', [\App\Http\Controllers\Student\PaymentController::class, 'index'])->name('payments.index');

        // Document Requests (view only for students)
        Route::get('/documents', [\App\Http\Controllers\Student\DocumentRequestController::class, 'index'])->name('documents.index');
    });

    // Parent Routes
    Route::prefix('parent')->name('parent.')->middleware(['role:parent', 'parent.profile'])->group(function () {
        Route::get('/', function () { return redirect()->route('parent.profile.index'); });
        Route::get('/profile', [\App\Http\Controllers\ParentPortal\ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile', [\App\Http\Controllers\ParentPortal\ProfileController::class, 'update'])->name('profile.update');
        Route::get('/dashboard', [ParentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/grades', [ParentGradeController::class, 'index'])->name('grades.index');
        Route::get('/attendance', [\App\Http\Controllers\ParentPortal\AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/payments', [ParentPaymentController::class, 'index'])->name('payments.index');
        Route::get('/billing', [ParentPaymentController::class, 'index'])->name('billing.index');
        Route::get('/children/{student}/accounting-file', [ParentPaymentController::class, 'showAccountingFile'])->name('children.accounting-file');
        Route::get('/documents', [ParentDocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents', [ParentDocumentController::class, 'store'])
            ->middleware('throttle:document-requests')
            ->name('documents.store');
        Route::post('/documents/{document}/payment-reference', [ParentDocumentController::class, 'submitPaymentReference'])
            ->name('documents.payment-reference');
        Route::get('/announcements', [ParentAnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/messages', [ParentDashboardController::class, 'messagesIndex'])->name('messages.index');
        Route::post('/messages', [ParentDashboardController::class, 'messagesStore'])->name('messages.store');
        Route::get('/messages/poll', [ParentDashboardController::class, 'messagesPoll'])
            ->middleware('throttle:30,1')
            ->name('messages.poll');
        
        // Parent Feedback Routes
        Route::get('/feedback', [\App\Http\Controllers\ParentPortal\FeedbackController::class, 'index'])->name('feedback.index');
        Route::get('/feedback/create', [\App\Http\Controllers\ParentPortal\FeedbackController::class, 'create'])->name('feedback.create');
        Route::post('/feedback', [\App\Http\Controllers\ParentPortal\FeedbackController::class, 'store'])->name('feedback.store');
    });

    // Authorized Payment Channel QR Delivery (GCash / Bank Transfer QR Images)
    Route::get('/payment-channels/{code}/qr', [\App\Http\Controllers\Admin\DocumentRequestController::class, 'serveChannelQr'])->name('payment-channels.qr');
});

// Shared Hosting Fallback: stream files from storage/app/public if symlink is missing
Route::get('storage/{path}', function (string $path) {
    if (str_contains($path, '..')) {
        abort(400);
    }

    $baseDir = realpath(storage_path('app/public'));
    if (!$baseDir) {
        abort(404);
    }

    $normalizedPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    $fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . $normalizedPath);

    if (!$fullPath || !str_starts_with($fullPath, $baseDir . DIRECTORY_SEPARATOR) || is_dir($fullPath)) {
        abort(404);
    }

    $mimeType = @mime_content_type($fullPath) ?: 'application/octet-stream';
    return response()->file($fullPath, [
        'Content-Type'  => $mimeType,
        'Cache-Control' => 'public, max-age=604800, immutable',
    ]);
})->where('path', '.*')->name('storage.fallback');
