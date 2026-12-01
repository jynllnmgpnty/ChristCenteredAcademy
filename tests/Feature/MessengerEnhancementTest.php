<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\MessageUserDeletion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessengerEnhancementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user1;
    protected User $user2;
    protected User $intruder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user1 = User::factory()->create(['role' => 'teacher']);
        $this->user2 = User::factory()->create(['role' => 'parent']);
        $this->intruder = User::factory()->create(['role' => 'student']);
    }

    public function test_user_can_edit_own_message_within_15_minutes()
    {
        $message = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Original message text',
        ]);
        $message->created_at = Carbon::now()->subMinutes(5);
        $message->updated_at = Carbon::now()->subMinutes(5);
        $message->saveQuietly();

        $response = $this->actingAs($this->user1)
            ->patchJson("/messages/{$message->id}", [
                'content' => 'Updated message text'
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'        => $message->id,
                    'content'   => 'Updated message text',
                    'is_edited' => true,
                ]
            ]);

        $this->assertDatabaseHas('messages', [
            'id'        => $message->id,
            'content'   => 'Updated message text',
            'is_edited' => 1,
        ]);
    }

    public function test_user_cannot_edit_message_after_15_minutes()
    {
        $message = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Old message text',
        ]);
        \Illuminate\Support\Facades\DB::table('messages')->where('id', $message->id)->update([
            'created_at' => Carbon::now()->subMinutes(16),
            'updated_at' => Carbon::now()->subMinutes(16),
        ]);

        $response = $this->actingAs($this->user1)
            ->patchJson("/messages/{$message->id}", [
                'content' => 'Trying to edit after 16 minutes'
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertDatabaseHas('messages', [
            'id'        => $message->id,
            'content'   => 'Old message text',
            'is_edited' => 0,
        ]);
    }

    public function test_user_cannot_edit_someone_elses_message()
    {
        $message = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'User 1 message',
        ]);

        $response = $this->actingAs($this->intruder)
            ->patchJson("/messages/{$message->id}", [
                'content' => 'Hacked message text'
            ]);

        $response->assertStatus(403);
    }

    public function test_user_can_unsend_own_message_for_everyone()
    {
        $message = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Sensitive message to wipe',
        ]);

        $response = $this->actingAs($this->user1)
            ->postJson("/messages/{$message->id}/unsend");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'        => $message->id,
                    'is_unsent' => true,
                ]
            ]);

        $fresh = $message->fresh();
        $this->assertTrue($fresh->is_unsent);
        $this->assertEquals('', $fresh->content);
        $this->assertEquals('', $fresh->message_text);

        // Cannot edit an unsent message
        $editResponse = $this->actingAs($this->user1)
            ->patchJson("/messages/{$message->id}", [
                'content' => 'Try editing unsent message'
            ]);
        $editResponse->assertStatus(422);
    }

    public function test_user_can_delete_message_for_themselves_only()
    {
        $message = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Message to delete for me',
        ]);

        // User 1 deletes for themselves
        $response = $this->actingAs($this->user1)
            ->deleteJson("/messages/{$message->id}/for-me");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'                => $message->id,
                    'is_deleted_for_me' => true,
                    'display_text'      => 'You deleted a message',
                ]
            ]);

        $this->assertDatabaseHas('message_user_deletions', [
            'user_id'    => $this->user1->id,
            'message_id' => $message->id,
        ]);

        // Poll by user 1: message does not disappear; it renders FB tombstone "You deleted a message"
        $pollUser1 = $this->actingAs($this->user1)
            ->getJson("/messages/poll?conversation_id={$this->user2->id}");
        $pollUser1->assertStatus(200);
        $this->assertCount(1, $pollUser1->json('messages'));
        $this->assertEquals('You deleted a message', $pollUser1->json('messages.0.display_text'));
        $this->assertTrue($pollUser1->json('messages.0.is_deleted_for_me'));
        $this->assertTrue($pollUser1->json('messages.0.is_tombstone'));

        // Poll by user 2 still receives this message in original unmutated form
        $pollUser2 = $this->actingAs($this->user2)
            ->getJson("/messages/poll?conversation_id={$this->user1->id}");
        $pollUser2->assertStatus(200);
        $this->assertCount(1, $pollUser2->json('messages'));
        $this->assertEquals('Message to delete for me', $pollUser2->json('messages.0.display_text'));
        $this->assertFalse($pollUser2->json('messages.0.is_deleted_for_me'));
        $this->assertFalse($pollUser2->json('messages.0.is_tombstone'));
    }

    public function test_receiver_deleting_sender_message_displays_you_deleted_a_message_while_sender_keeps_original()
    {
        // Sender (user 1) sends message to receiver (user 2)
        $message = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Hello from user 1',
        ]);

        // Receiver (user 2) deletes for themselves
        $response = $this->actingAs($this->user2)
            ->deleteJson("/messages/{$message->id}/for-me");
        $response->assertStatus(200);

        // Receiver polls: displays "You deleted a message"
        $pollReceiver = $this->actingAs($this->user2)
            ->getJson("/messages/poll?conversation_id={$this->user1->id}");
        $pollReceiver->assertStatus(200);
        $this->assertEquals('You deleted a message', $pollReceiver->json('messages.0.display_text'));
        $this->assertTrue($pollReceiver->json('messages.0.is_deleted_for_me'));

        // Sender polls: still sees original message text
        $pollSender = $this->actingAs($this->user1)
            ->getJson("/messages/poll?conversation_id={$this->user2->id}");
        $pollSender->assertStatus(200);
        $this->assertEquals('Hello from user 1', $pollSender->json('messages.0.display_text'));
        $this->assertFalse($pollSender->json('messages.0.is_deleted_for_me'));
    }

    public function test_sender_unsending_message_displays_user_name_deleted_this_message_for_receiver()
    {
        $message = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Message to unsend',
        ]);

        // Sender unsends
        $this->actingAs($this->user1)
            ->postJson("/messages/{$message->id}/unsend")
            ->assertStatus(200);

        // Sender polls: displays "You deleted a message"
        $pollSender = $this->actingAs($this->user1)
            ->getJson("/messages/poll?conversation_id={$this->user2->id}");
        $pollSender->assertStatus(200);
        $this->assertEquals('You deleted a message', $pollSender->json('messages.0.display_text'));
        $this->assertTrue($pollSender->json('messages.0.is_unsent'));

        // Receiver polls: displays "{Sender Name} deleted this message"
        $pollReceiver = $this->actingAs($this->user2)
            ->getJson("/messages/poll?conversation_id={$this->user1->id}");
        $pollReceiver->assertStatus(200);
        $expected = "{$this->user1->name} deleted this message";
        $this->assertEquals($expected, $pollReceiver->json('messages.0.display_text'));
        $this->assertTrue($pollReceiver->json('messages.0.is_unsent'));
    }

    public function test_watermark_polling_catches_edits_to_historical_messages()
    {
        $syncTime = Carbon::now()->subMinutes(10)->toISOString();

        $message = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Before edit',
        ]);
        \Illuminate\Support\Facades\DB::table('messages')->where('id', $message->id)->update([
            'created_at' => Carbon::now()->subMinutes(20),
            'updated_at' => Carbon::now()->subMinutes(20),
        ]);

        // Poll before edit with last_sync = 10 mins ago (should be empty because message was updated 20 mins ago)
        $pollInitial = $this->actingAs($this->user2)
            ->getJson("/messages/poll?conversation_id={$this->user1->id}&last_sync={$syncTime}");
        $pollInitial->assertStatus(200);
        $this->assertEmpty($pollInitial->json('messages'));

        // Now user 1 edits message
        $message->update([
            'content'      => 'Edited content',
            'is_edited'    => true,
            'edited_at'    => Carbon::now(),
        ]);

        // Poll after edit with last_sync = 10 mins ago (catches updated_at > last_sync!)
        $pollAfter = $this->actingAs($this->user2)
            ->getJson("/messages/poll?conversation_id={$this->user1->id}&last_sync={$syncTime}");
        $pollAfter->assertStatus(200);
        $this->assertCount(1, $pollAfter->json('messages'));
        $this->assertEquals('Edited content', $pollAfter->json('messages.0.content'));
        $this->assertTrue($pollAfter->json('messages.0.is_edited'));
    }

    public function test_user_can_archive_and_unarchive_conversation()
    {
        // 1. Archive conversation
        $archiveRes = $this->actingAs($this->user1)
            ->postJson("/messages/conversations/{$this->user2->id}/archive");

        $archiveRes->assertStatus(200)
            ->assertJson([
                'success'     => true,
                'is_archived' => true,
                'partner_id'  => $this->user2->id,
            ]);

        $this->assertDatabaseHas('conversation_settings', [
            'user_id'     => $this->user1->id,
            'partner_id'  => $this->user2->id,
            'is_archived' => 1,
        ]);

        // 2. Unarchive conversation
        $unarchiveRes = $this->actingAs($this->user1)
            ->postJson("/messages/conversations/{$this->user2->id}/unarchive");

        $unarchiveRes->assertStatus(200)
            ->assertJson([
                'success'     => true,
                'is_archived' => false,
                'partner_id'  => $this->user2->id,
            ]);

        $this->assertDatabaseHas('conversation_settings', [
            'user_id'     => $this->user1->id,
            'partner_id'  => $this->user2->id,
            'is_archived' => 0,
        ]);
    }

    public function test_user_can_delete_entire_conversation_and_clear_past_messages_for_themselves()
    {
        // Create 2 messages in the thread
        $m1 = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Message 1 to be cleared',
        ]);
        $m2 = Message::create([
            'sender_id'    => $this->user2->id,
            'receiver_id'  => $this->user1->id,
            'content'      => 'Message 2 to be cleared',
        ]);

        // User 1 deletes conversation
        $deleteRes = $this->actingAs($this->user1)
            ->deleteJson("/messages/conversations/{$this->user2->id}");

        $deleteRes->assertStatus(200)
            ->assertJson([
                'success'    => true,
                'partner_id' => $this->user2->id,
            ]);

        // Conversation setting has cleared_at
        $this->assertDatabaseHas('conversation_settings', [
            'user_id'    => $this->user1->id,
            'partner_id' => $this->user2->id,
        ]);

        // Past messages are added to message_user_deletions for user 1
        $this->assertDatabaseHas('message_user_deletions', [
            'user_id'    => $this->user1->id,
            'message_id' => $m1->id,
        ]);
        $this->assertDatabaseHas('message_user_deletions', [
            'user_id'    => $this->user1->id,
            'message_id' => $m2->id,
        ]);

        // Subsequent poll by user 1 returns 0 messages because created_at <= cleared_at
        $pollUser1 = $this->actingAs($this->user1)
            ->getJson("/messages/poll?conversation_id={$this->user2->id}");
        $pollUser1->assertStatus(200);
        $this->assertEmpty($pollUser1->json('messages'));

        // User 2 still has both messages in their poll
        $pollUser2 = $this->actingAs($this->user2)
            ->getJson("/messages/poll?conversation_id={$this->user1->id}");
        $pollUser2->assertStatus(200);
        $this->assertCount(2, $pollUser2->json('messages'));
    }

    public function test_deleting_conversation_erases_all_messages_including_tombstones_and_starts_fresh()
    {
        // 1. Create a message and unsend it (producing tombstone)
        $m1 = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'First message',
            'is_unsent'    => true,
        ]);

        // 2. Create another message that was "Delete for Me" by user 1 (producing tombstone)
        $m2 = Message::create([
            'sender_id'    => $this->user2->id,
            'receiver_id'  => $this->user1->id,
            'content'      => 'Incoming message',
        ]);
        MessageUserDeletion::create([
            'user_id'    => $this->user1->id,
            'message_id' => $m2->id,
        ]);

        // 3. Normal message
        $m3 = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Active text',
        ]);

        // Before delete: user 1 sees 3 messages (2 tombstones, 1 normal)
        $beforePoll = $this->actingAs($this->user1)
            ->getJson("/messages/poll?conversation_id={$this->user2->id}");
        $beforePoll->assertStatus(200);
        $this->assertCount(3, $beforePoll->json('messages'));

        // 4. User 1 deletes the entire conversation
        $this->actingAs($this->user1)
            ->deleteJson("/messages/conversations/{$this->user2->id}")
            ->assertStatus(200);

        // 5. User 1 polls: ALL messages and tombstones are completely erased (0 messages returned)
        $afterDeletePoll = $this->actingAs($this->user1)
            ->getJson("/messages/poll?conversation_id={$this->user2->id}");
        $afterDeletePoll->assertStatus(200);
        $this->assertEmpty($afterDeletePoll->json('messages'));

        // 6. User 1 sends a brand new message to start fresh
        $newMessage = Message::create([
            'sender_id'    => $this->user1->id,
            'receiver_id'  => $this->user2->id,
            'content'      => 'Brand new fresh conversation',
        ]);
        $newMessage->created_at = Carbon::now()->addSeconds(5);
        $newMessage->updated_at = Carbon::now()->addSeconds(5);
        $newMessage->saveQuietly();

        // 7. Polling now returns ONLY the fresh message
        $freshPoll = $this->actingAs($this->user1)
            ->getJson("/messages/poll?conversation_id={$this->user2->id}");
        $freshPoll->assertStatus(200);
        $this->assertCount(1, $freshPoll->json('messages'));
        $this->assertEquals('Brand new fresh conversation', $freshPoll->json('messages.0.content'));
        $this->assertFalse($freshPoll->json('messages.0.is_tombstone'));
    }
}
