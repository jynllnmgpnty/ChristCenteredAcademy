<?php

namespace Tests\Feature;

use App\Models\ChatbotLog;
use App\Services\Chatbot\HandbookIngestionService;
use App\Services\Chatbot\HandbookRAGService;
use App\Services\Chatbot\HandbookRetrievalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotConversationalNlpTest extends TestCase
{
    use RefreshDatabase;

    public function test_tagalog_gratitude_returns_polite_filipino_reply_and_gratitude_intent(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'salamat',
            'conversationId' => 'test-conv-grat-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'gratitude',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('Walang anuman po', $reply);
        $this->assertStringContainsString('Christ Centered Academy', $reply);

        $this->assertDatabaseHas('chatbot_logs', [
            'user_message' => 'salamat',
            'intent'       => 'gratitude',
            'is_resolved'  => true,
        ]);
    }

    public function test_english_gratitude_returns_polite_english_reply_and_gratitude_intent(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'thank you so much',
            'conversationId' => 'test-conv-grat-2',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'gratitude',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('welcome', strtolower($reply));
        $this->assertStringContainsString('Christ Centered Academy', $reply);
    }

    public function test_tagalog_inquiry_starter_prompts_user_in_polite_filipino(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'may tanong ako',
            'conversationId' => 'test-conv-inq-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'inquiry_starter',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('Opo, handa po akong', $reply);
        $this->assertStringContainsString('Admissions', $reply);
    }

    public function test_conversational_feedback_handles_user_correction_graciously(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'hindi question yan',
            'conversationId' => 'test-conv-fb-1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'intent'   => 'conversational_feedback',
            'resolved' => true,
        ]);

        $reply = $response->json('reply');
        $this->assertStringContainsString('Ipagpaumanhin po', $reply);
    }

    public function test_contextual_why_clarification_resolves_based_on_previous_turn(): void
    {
        $convId = 'test-conv-multi-1';

        // Turn 1: User asks about enrollment -> Bot asks for grade level
        $t1 = $this->postJson('/api/chatbot/query', [
            'message'        => 'i have question on enrollment',
            'conversationId' => $convId,
        ]);
        $t1->assertOk();
        $this->assertEquals('enrollment_grade_clarification', $t1->json('intent'));

        // Turn 2: User asks "why?" -> Bot explains contextually why grade is needed
        $t2 = $this->postJson('/api/chatbot/query', [
            'message'        => 'why?',
            'conversationId' => $convId,
        ]);
        $t2->assertOk();
        $this->assertEquals('clarification', $t2->json('intent'));
        $this->assertTrue($t2->json('resolved'));

        $reply = $t2->json('reply');
        $this->assertStringContainsString('grade level', strtolower($reply));
        $this->assertStringContainsString('Kindergarten', $reply);
    }

    public function test_frustrated_courtesy_bawal_magpasalamat_is_not_treated_as_out_of_scope(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'bawal magpasalamat?',
            'conversationId' => 'test-conv-courtesy-1',
        ]);

        $response->assertOk();
        $this->assertEquals('gratitude', $response->json('intent'));
        $this->assertTrue($response->json('resolved'));
    }

    public function test_explicitly_out_of_scope_query_still_triggers_out_of_scope(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'what is the current price of bitcoin and how to trade crypto?',
            'conversationId' => 'test-conv-oos-1',
        ]);

        $response->assertOk();
        $this->assertEquals('out_of_scope', $response->json('intent'));
        $this->assertFalse($response->json('resolved'));
    }

    public function test_unrelated_general_query_does_not_dump_preschool_chunk(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'pambansang bayani ng pilipinas',
            'conversationId' => 'test-conv-bayani-1',
        ]);

        $response->assertOk();
        $this->assertEquals('out_of_scope', $response->json('intent'));
        $reply = $response->json('reply');
        $this->assertStringNotContainsString('Nursery (Ages 3–4)', $reply);
        $this->assertStringNotContainsString('Nursery', $reply);
    }

    public function test_missing_cca_specific_info_does_not_dump_preschool_chunk(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'lyrics ng cca',
            'conversationId' => 'test-conv-lyrics-1',
        ]);

        $response->assertOk();
        $reply = $response->json('reply');
        $this->assertStringNotContainsString('Nursery (Ages 3–4)', $reply);
    }

    public function test_conversational_greeting_is_friendly_and_warm(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'hi',
            'conversationId' => 'test-conv-greet-1',
        ]);

        $response->assertOk();
        $this->assertEquals('greeting', $response->json('intent'));
        $reply = $response->json('reply');
        $this->assertStringNotContainsString('formally assist', $reply);
        $this->assertStringContainsString('Christ Centered Academy', $reply);
    }

    public function test_clean_text_removes_citations_and_normalizes_formatting(): void
    {
        $ingestionService = app(HandbookIngestionService::class);
        $dirtyText = "<b>Graduation Criteria</b> (CCA Student Handbook Page 19)\n\n• Honors: Following DepEd Order No. 36.   \r\n\r\n• Clearances required.";
        $cleaned = $ingestionService->cleanText($dirtyText);

        $this->assertStringNotContainsString('(CCA Student Handbook Page 19)', $cleaned);
        $this->assertStringNotContainsString('<b>', $cleaned);
        $this->assertStringNotContainsString('</b>', $cleaned);
        $this->assertStringContainsString('Graduation Criteria', $cleaned);
        $this->assertStringContainsString('• Honors: Following DepEd Order No. 36.', $cleaned);
    }

    public function test_chunk_text_produces_chunks_strictly_between_300_and_800_characters(): void
    {
        $ingestionService = app(HandbookIngestionService::class);
        $pages = $ingestionService->loadHandbookPages();

        $chunkCount = 0;
        foreach ($pages as $p) {
            foreach ($p['sections'] as $s) {
                $cleaned = $ingestionService->cleanText($s['content']);
                $chunks = $ingestionService->chunkText($p['title'], $s['title'], $cleaned, 300, 800);

                foreach ($chunks as $c) {
                    $len = mb_strlen($c);
                    $chunkCount++;
                    $this->assertGreaterThanOrEqual(300, $len, "Chunk in '{$s['title']}' is too short: {$len} chars");
                    $this->assertLessThanOrEqual(800, $len, "Chunk in '{$s['title']}' is too long: {$len} chars");
                }
            }
        }

        $this->assertGreaterThan(25, $chunkCount);
    }

    public function test_retrieval_enforces_top_k_between_3_and_5(): void
    {
        $retrievalService = app(HandbookRetrievalService::class);

        // Even if caller asks for top_k = 1, it must be clamped to at least 3
        $resLow = $retrievalService->retrieve('tuition and payment plans', topK: 1);
        if ($resLow['has_match']) {
            $this->assertGreaterThanOrEqual(3, count($resLow['chunks']));
            $this->assertLessThanOrEqual(5, count($resLow['chunks']));
        }

        // Even if caller asks for top_k = 10, it must be clamped to at most 5
        $resHigh = $retrievalService->retrieve('tuition and payment plans', topK: 10);
        if ($resHigh['has_match']) {
            $this->assertLessThanOrEqual(5, count($resHigh['chunks']));
            $this->assertGreaterThanOrEqual(3, count($resHigh['chunks']));
        }
    }

    public function test_rephrase_naturally_calls_gemini_and_sends_chat_history_with_prompt(): void
    {
        config([
            'gemini.enabled'       => true,
            'gemini.api_key'       => 'test-mock-api-key',
            'gemini.model'         => 'gemini-3.5-flash',
            'gemini.fake_in_tests' => true,
        ]);

        $mockNaturalReply = "Magandang araw po! Malugod po kayong tinatanggap sa Christ Centered Academy. Paano ko po kayo matutulungan ngayon?";

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => $mockNaturalReply]
                            ]
                        ]
                    ]
                ]
            ], 200)
        ]);

        $ragService = app(HandbookRAGService::class);
        $baseReply = "Good day! Welcome to Christ Centered Academy. How may I assist you?";
        $history = [
            ['role' => 'user', 'text' => 'kumusta po'],
            ['role' => 'assistant', 'text' => 'Mabuti naman po!'],
        ];

        $rephrased = $ragService->rephraseNaturally($baseReply, 'pwede magtanong?', $history);

        $this->assertEquals($mockNaturalReply, $rephrased);

        // Verify request payload sent to Gemini contains chat history and "Rephrase naturally:"
        Http::assertSent(function ($request) use ($baseReply) {
            $body = json_decode($request->body(), true);
            $contents = $body['contents'] ?? [];

            // Must include chat history turns
            $hasHistoryTurn = false;
            foreach ($contents as $turn) {
                if (($turn['parts'][0]['text'] ?? '') === 'kumusta po') {
                    $hasHistoryTurn = true;
                }
            }

            // Must contain "Rephrase naturally: {reply}"
            $lastTurn = end($contents);
            $lastText = $lastTurn['parts'][0]['text'] ?? '';
            $hasRephrasePrompt = str_contains($lastText, "Rephrase naturally: {$baseReply}");

            return $hasHistoryTurn && $hasRephrasePrompt;
        });
    }

    public function test_rephrase_naturally_gracefully_falls_back_to_base_reply_when_gemini_fails(): void
    {
        config([
            'gemini.enabled'       => true,
            'gemini.api_key'       => 'test-mock-api-key',
            'gemini.model'         => 'gemini-3.5-flash',
            'gemini.fake_in_tests' => true,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => 'Resource Exhausted / Rate limit'], 429)
        ]);

        $ragService = app(HandbookRAGService::class);
        $baseReply = "💵 **Down Payment sa Enrollment**: Php 5,000.00 OSF.";

        $result = $ragService->rephraseNaturally($baseReply, 'magkano down payment?');

        // Must smoothly return unmodified base reply on Gemini rate limit
        $this->assertEquals($baseReply, $result);
    }

    public function test_kinder_to_grade_6_enrollment_fees_overview_returns_complete_fee_schedule(): void
    {
        $response = $this->postJson('/api/chatbot/query', [
            'message'        => 'kinder to grade 6 enrollment fees',
            'conversationId' => 'test-conv-k6-fees',
        ]);

        $response->assertOk();
        $this->assertEquals('tuition_overview', $response->json('intent'));
        $this->assertTrue($response->json('resolved'));

        $reply = $response->json('reply');
        $this->assertStringContainsString('Php 15,000.00', $reply);
        $this->assertStringContainsString('Php 4,500.00', $reply);
        $this->assertStringContainsString('Php 27,900.00', $reply);
        $this->assertStringContainsString('Php 17,000.00', $reply);
        $this->assertStringContainsString('Php 1,880.00', $reply);
        $this->assertStringContainsString('Php 32,600.00', $reply);
        $this->assertStringContainsString('Php 19,000.00', $reply);
        $this->assertStringContainsString('Php 2,080.00', $reply);
        $this->assertStringContainsString('Php 34,600.00', $reply);
        $this->assertStringContainsString('Php 1,900.00', $reply);
        $this->assertStringContainsString('Php 1,800.00', $reply);
    }

    public function test_grade_specific_kinder_and_elementary_fee_queries_return_accurate_breakdowns(): void
    {
        $kinder = $this->postJson('/api/chatbot/query', [
            'message'        => 'how much is kindergarten enrollment fee?',
            'conversationId' => 'test-conv-kinder-fee',
        ]);
        $kinder->assertOk();
        $this->assertEquals('grade_specific_tuition', $kinder->json('intent'));
        $kinderReply = $kinder->json('reply');
        $this->assertStringContainsString('Php 15,000.00', $kinderReply);
        $this->assertStringContainsString('Php 11,000.00', $kinderReply);
        $this->assertStringContainsString('Php 4,500.00', $kinderReply);
        $this->assertStringContainsString('Php 27,900.00', $kinderReply);

        $grade2 = $this->postJson('/api/chatbot/query', [
            'message'        => 'grade 2 tuition and enrollment fees',
            'conversationId' => 'test-conv-g2-fee',
        ]);
        $grade2->assertOk();
        $this->assertEquals('grade_specific_tuition', $grade2->json('intent'));
        $grade2Reply = $grade2->json('reply');
        $this->assertStringContainsString('Php 17,000.00', $grade2Reply);
        $this->assertStringContainsString('Php 11,900.00', $grade2Reply);
        $this->assertStringContainsString('Php 5,000.00', $grade2Reply);
        $this->assertStringContainsString('Php 5,600.00', $grade2Reply);
        $this->assertStringContainsString('Php 1,880.00', $grade2Reply);
        $this->assertStringContainsString('Php 32,600.00', $grade2Reply);

        $grade5 = $this->postJson('/api/chatbot/query', [
            'message'        => 'magkano bayad sa grade 5',
            'conversationId' => 'test-conv-g5-fee',
        ]);
        $grade5->assertOk();
        $this->assertEquals('grade_specific_tuition', $grade5->json('intent'));
        $grade5Reply = $grade5->json('reply');
        $this->assertStringContainsString('Php 19,000.00', $grade5Reply);
        $this->assertStringContainsString('Php 11,900.00', $grade5Reply);
        $this->assertStringContainsString('Php 5,000.00', $grade5Reply);
        $this->assertStringContainsString('Php 2,080.00', $grade5Reply);
        $this->assertStringContainsString('Php 34,600.00', $grade5Reply);
    }

    public function test_retrieval_service_indexes_kinder_and_grade_6_fee_chunks(): void
    {
        $retrievalService = app(HandbookRetrievalService::class);
        $kinderRes = $retrievalService->retrieve('kindergarten enrollment fee tuition 15000', topK: 5);
        $kinderText = implode("\n", array_column($kinderRes['chunks'] ?? [], 'content'));
        $this->assertStringContainsString('Php 15,000.00', $kinderText);

        $g6Res = $retrievalService->retrieve('grade 6 tuition robotics fee 19000', topK: 5);
        $g6Text = implode("\n", array_column($g6Res['chunks'] ?? [], 'content'));
        $this->assertStringContainsString('Php 19,000.00', $g6Text);
    }
}
