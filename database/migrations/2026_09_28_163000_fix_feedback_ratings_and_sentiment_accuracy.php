<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Feedback;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Feedback::alignRatingsWithSentiment();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reversal needed
    }
};
