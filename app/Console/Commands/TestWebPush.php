<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\GeneralAnnouncementPush;
use Illuminate\Console\Command;

class TestWebPush extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cca:test-push {user_id : The ID of the user to send a test push notification to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test Web Push notification to a chosen user account';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $userId = (int) $this->argument('user_id');
        $user = User::find($userId);

        if (!$user) {
            $this->error("User #{$userId} not found.");
            return self::FAILURE;
        }

        $subCount = $user->pushSubscriptions()->count();
        if ($subCount === 0) {
            $this->warn("User #{$user->id} ({$user->name} / {$user->role}) has 0 registered push subscriptions.");
            return self::FAILURE;
        }

        $targetUrl = match ($user->role) {
            'parent'  => '/parent/dashboard',
            'student' => '/student/dashboard',
            'teacher' => '/teacher/dashboard',
            'admin'   => '/admin/dashboard',
            default   => '/',
        };

        try {
            $user->notifyNow(new GeneralAnnouncementPush(
                "Test push notification for {$user->name}",
                $targetUrl
            ));

            $this->info("Test Web Push dispatched immediately to {$user->name} ({$subCount} device subscription(s)).");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("Failed to dispatch test Web Push: " . $e->getMessage());
            return self::FAILURE;
        }
    }
}

