<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\ParentRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectMessageEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $parentUser;
    private User $unrelatedUser;
    private ParentRecord $parentRecord;
    private Message $message;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::create([
            'name'       => 'Teacher Reyes',
            'first_name' => 'Teacher',
            'last_name'  => 'Reyes',
            'email'      => 'teacher.reyes@test.com',
            'role'       => 'teacher',
            'password'   => bcrypt('password'),
            'is_active'  => true,
            'dnd_enabled'=> false,
        ]);

        $this->parentUser = User::create([
            'name'       => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name'  => 'Santos',
            'email'      => 'maria.santos@test.com',
            'role'       => 'parent',
            'password'   => bcrypt('password'),
            'is_active'  => true,
            'dnd_enabled'=> false,
        ]);

        $this->parentRecord = ParentRecord::create([
            'user_id'    => $this->parentUser->id,
            'first_name' => 'Maria',
            'last_name'  => 'Santos',
            'email'      => 'maria.santos@test.com',
            'phone'      => '09123456789',
        ]);

        $this->unrelatedUser = User::create([
            'name'       => 'John Doe',
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'email'      => 'john.doe@test.com',
            'role'       => 'parent',
            'password'   => bcrypt('password'),
            'is_active'  => true,
        ]);

        $this->message = Message::create([
            'sender_id'    => $this->teacher->id,
            'receiver_id'  => $this->parentUser->id,
            'message_text' => 'Good day, Maria! Please review your child progress.',
            'content'      => 'Good day, Maria! Please review your child progress.',
            'is_read'      => false,
        ]);
    }

    public function test_participant_can_toggle_reaction_on_message(): void
    {
        // 1. Add reaction 'heart'
        $response = $this->actingAs($this->parentUser)
            ->postJson(route('messages.react', $this->message), [
                'reaction' => 'heart',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action'  => 'added',
        ]);

        $this->assertDatabaseHas('message_reactions', [
            'message_id' => $this->message->id,
            'user_id'    => $this->parentUser->id,
            'reaction'   => 'heart',
        ]);

        // 2. Toggle same reaction removes it
        $response2 = $this->actingAs($this->parentUser)
            ->postJson(route('messages.react', $this->message), [
                'reaction' => 'heart',
            ]);

        $response2->assertStatus(200);
        $response2->assertJson([
            'success' => true,
            'action'  => 'removed',
        ]);

        $this->assertDatabaseMissing('message_reactions', [
            'message_id' => $this->message->id,
            'user_id'    => $this->parentUser->id,
            'reaction'   => 'heart',
        ]);
    }

    public function test_non_participant_cannot_react_to_private_message(): void
    {
        $response = $this->actingAs($this->unrelatedUser)
            ->postJson(route('messages.react', $this->message), [
                'reaction' => 'like',
            ]);

        $response->assertStatus(403);
    }

    public function test_user_can_toggle_dnd_mode(): void
    {
        $this->assertFalse($this->parentUser->isDnd());

        $response = $this->actingAs($this->parentUser)
            ->postJson(route('messages.settings.dnd'));

        $response->assertStatus(200);
        $response->assertJson([
            'success'     => true,
            'dnd_enabled' => true,
        ]);

        $this->parentUser->refresh();
        $this->assertTrue($this->parentUser->isDnd());

        // Toggle back off
        $response2 = $this->actingAs($this->parentUser)
            ->postJson(route('messages.settings.dnd'));

        $response2->assertStatus(200);
        $response2->assertJson([
            'success'     => true,
            'dnd_enabled' => false,
        ]);
        $this->parentUser->refresh();
        $this->assertFalse($this->parentUser->isDnd());
    }

    public function test_parent_messaging_teacher_after_6pm_is_restricted(): void
    {
        // Travel to 7:30 PM (19:30) PHT
        Carbon::setTestNow(Carbon::parse('2026-11-05 19:30:00', 'Asia/Manila'));

        $response = $this->actingAs($this->parentUser)
            ->postJson(route('parent.messages.store'), [
                'receiver_id'  => $this->teacher->id,
                'message_text' => 'Good evening teacher, are grades out?',
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success'        => false,
            'is_quiet_hours' => true,
        ]);

        Carbon::setTestNow(); // Reset time mock
    }

    public function test_parent_messaging_teacher_during_school_hours_succeeds(): void
    {
        // Travel to 10:30 AM (10:30) PHT
        Carbon::setTestNow(Carbon::parse('2026-11-05 10:30:00', 'Asia/Manila'));

        $response = $this->actingAs($this->parentUser)
            ->postJson(route('parent.messages.store'), [
                'receiver_id'  => $this->teacher->id,
                'message_text' => 'Good morning teacher, thank you for your update.',
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('messages', [
            'sender_id'    => $this->parentUser->id,
            'receiver_id'  => $this->teacher->id,
            'message_text' => 'Good morning teacher, thank you for your update.',
        ]);

        Carbon::setTestNow(); // Reset time mock
    }
}

