<?php

namespace Tests\Feature;

use App\Services\Chatbot\HandbookRAGService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotMarjuruIdentityTest extends TestCase
{
    /** @test */
    public function identity_query_in_english_returns_marjuru_introduction()
    {
        $ragService = app(HandbookRAGService::class);
        $res = $ragService->answer('Who are you?');

        $this->assertEquals('bot_identity', $res['intent']);
        $this->assertStringContainsString('Marjuru', $res['reply']);
        $this->assertStringContainsString('e-CCA virtual assistant', $res['reply']);
        $this->assertStringContainsString('Christ Centered Academy', $res['reply']);
    }

    /** @test */
    public function what_is_your_name_returns_marjuru_persona()
    {
        $ragService = app(HandbookRAGService::class);
        $res = $ragService->answer('What is your name?');

        $this->assertEquals('bot_identity', $res['intent']);
        $this->assertStringContainsString('Marjuru', $res['reply']);
    }

    /** @test */
    public function compound_greeting_with_identity_returns_marjuru_introduction()
    {
        $ragService = app(HandbookRAGService::class);
        $res = $ragService->answer('Hi, who are you?');

        $this->assertEquals('bot_identity', $res['intent']);
        $this->assertStringContainsString('Marjuru', $res['reply']);
    }

    /** @test */
    public function identity_query_in_tagalog_returns_polite_tagalog_marjuru_introduction()
    {
        $ragService = app(HandbookRAGService::class);
        $res = $ragService->answer('Sino ka ba?');

        $this->assertEquals('bot_identity', $res['intent']);
        $this->assertStringContainsString('Marjuru', $res['reply']);
        $this->assertStringContainsString('e-CCA virtual assistant', $res['reply']);
        $this->assertStringContainsString('Ako si', $res['reply']);
    }

    /** @test */
    public function ano_pangalan_mo_in_tagalog_returns_marjuru_introduction()
    {
        $ragService = app(HandbookRAGService::class);
        $res = $ragService->answer('Ano pong pangalan mo?');

        $this->assertEquals('bot_identity', $res['intent']);
        $this->assertStringContainsString('Marjuru', $res['reply']);
        $this->assertStringContainsString('Ako si', $res['reply']);
    }

    /** @test */
    public function pakilala_ka_in_tagalog_returns_marjuru_introduction()
    {
        $ragService = app(HandbookRAGService::class);
        $res = $ragService->answer('Pakilala ka nga');

        $this->assertEquals('bot_identity', $res['intent']);
        $this->assertStringContainsString('Marjuru', $res['reply']);
    }

    /** @test */
    public function empty_message_welcome_greeting_introduces_marjuru()
    {
        $ragService = app(HandbookRAGService::class);
        $res = $ragService->answer('');

        $this->assertEquals('greeting', $res['intent']);
        $this->assertStringContainsString('Marjuru', $res['reply']);
    }

    /** @test */
    public function api_endpoint_answers_marjuru_identity_query_via_http()
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message' => 'What is your name?',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('intent', 'bot_identity');
        $this->assertStringContainsString('Marjuru', $response->json('reply'));
    }

    /** @test */
    public function api_endpoint_answers_tagalog_sino_ka_via_http()
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message' => 'Sino ka?',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('intent', 'bot_identity');
        $this->assertStringContainsString('Marjuru', $response->json('reply'));
    }
}

