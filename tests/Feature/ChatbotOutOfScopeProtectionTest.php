<?php

namespace Tests\Feature;

use App\Services\Chatbot\HandbookRAGService;
use Tests\TestCase;

class ChatbotOutOfScopeProtectionTest extends TestCase
{
    protected HandbookRAGService $ragService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ragService = app(HandbookRAGService::class);
    }

    /**
     * Test that an unknown individual like Rene Baterbonia is strictly intercepted
     * and never hallucinated with external athlete/news facts.
     */
    public function test_unknown_individual_rene_baterbonia_is_strictly_intercepted(): void
    {
        $response = $this->ragService->answer('Who is Rene Baterbonia?', null, 'guest', null);

        $this->assertEquals('unknown_person', $response['intent']);
        $this->assertFalse($response['resolved']);
        $this->assertTrue($response['offerHandoff']);
        $this->assertStringContainsString('not listed in CCA\'s official', $response['reply']);
        $this->assertStringNotContainsString('Ateneo', $response['reply']);
        $this->assertStringNotContainsString('basketball', $response['reply']);
        $this->assertStringNotContainsString('drowned', $response['reply']);
    }

    /**
     * Test Tagalog inquiry for an unknown person returns polite Tagalog refusal.
     */
    public function test_unknown_person_in_tagalog_returns_polite_tagalog_refusal(): void
    {
        $response = $this->ragService->answer('Sino si Rene Baterbonia?', null, 'guest', null);

        $this->assertEquals('unknown_person', $response['intent']);
        $this->assertFalse($response['resolved']);
        $this->assertStringContainsString('wala po sa opisyal na talaan', $response['reply']);
    }

    /**
     * Test that an external celebrity/athlete is intercepted without calling general LLM trivia.
     */
    public function test_external_celebrity_is_intercepted_as_unknown_person(): void
    {
        $response = $this->ragService->answer('Who is LeBron James?', null, 'guest', null);

        $this->assertEquals('unknown_person', $response['intent']);
        $this->assertStringContainsString('not listed in CCA\'s official', $response['reply']);
    }

    /**
     * Test that inquiry for CCA's Principal returns Ma. Venus P. Alejandro and is NOT blocked.
     */
    public function test_official_principal_query_returns_school_head(): void
    {
        $response = $this->ragService->answer('Who is the principal of CCA?', null, 'guest', null);

        $this->assertNotEquals('unknown_person', $response['intent']);
        $this->assertStringContainsString('Venus', $response['reply']);
        $this->assertStringContainsString('Alejandro', $response['reply']);
    }

    /**
     * Test that inquiry for CCA's Founder returns Pastor Filemon D. Alejandro.
     */
    public function test_official_founder_query_returns_pastor_filemon(): void
    {
        $response = $this->ragService->answer('Who is the founder of CCA?', null, 'guest', null);

        $this->assertNotEquals('unknown_person', $response['intent']);
        $this->assertStringContainsString('Filemon', $response['reply']);
        $this->assertStringContainsString('Alejandro', $response['reply']);
    }

    /**
     * Test that inquiry for CCA's School Administrator returns Mr. Philemon C. Alejandro Jr.
     */
    public function test_official_school_administrator_query_returns_philemon_alejandro(): void
    {
        $response = $this->ragService->answer('Who is the school administrator?', null, 'guest', null);

        $this->assertNotEquals('unknown_person', $response['intent']);
        $this->assertStringContainsString('Philemon', $response['reply']);
        $this->assertStringContainsString('Alejandro', $response['reply']);
    }

    /**
     * Test that inquiry about sports awards at CCA returns official handbook program.
     */
    public function test_sports_awards_query_returns_official_program(): void
    {
        $response = $this->ragService->answer('sports awards at CCA', null, 'guest', null);

        $this->assertNotEquals('unknown_person', $response['intent']);
        $this->assertTrue(
            str_contains($response['reply'], 'Sports Day') ||
            str_contains($response['reply'], 'Intramurals') ||
            str_contains($response['reply'], 'Athlete of the Year')
        );
    }

    /**
     * Test that queries mentioning external athletic leagues are recognized as out-of-scope or blocked entity.
     */
    public function test_external_athletic_leagues_are_out_of_scope(): void
    {
        $response = $this->ragService->answer('Does CCA play in the UAAP or NCAA basketball tournament?', null, 'guest', null);

        $this->assertEquals('out_of_scope', $response['intent']);
        $this->assertTrue($response['offerHandoff']);
    }
}
