<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            DocumentTypeSeeder::class,
            CmsContentSeeder::class,
            DemoSeeder::class,
            AuditLogSeeder::class,
            CmsContentSeeder::class,
            CalendarEventsSeeder::class,
            FeedbackSentimentSeeder::class,
            ParentDirectorySeeder::class,
        ]);
    }
}
