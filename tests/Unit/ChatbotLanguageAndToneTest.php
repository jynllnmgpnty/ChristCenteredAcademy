<?php

namespace Tests\Unit;

use App\Services\Chatbot\HandbookRAGService;
use Tests\TestCase;

class ChatbotLanguageAndToneTest extends TestCase
{
    private HandbookRAGService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(HandbookRAGService::class);
    }

    public function test_detects_pure_english(): void
    {
        $english1 = "What are the requirements for kindergarten admission?";
        $english2 = "How much is the tuition fee and can I pay via monthly installment?";
        $english3 = "Where is the registrar office located?";

        $this->assertEquals('english', $this->service->detectLanguageStyle($english1));
        $this->assertEquals('english', $this->service->detectLanguageStyle($english2));
        $this->assertEquals('english', $this->service->detectLanguageStyle($english3));
    }

    public function test_detects_taglish(): void
    {
        $taglish1 = "Magkano po tuition fee sa grade 1?";
        $taglish2 = "Paano po mag-enroll sa kinder?";
        $taglish3 = "Saan po makikita yung schedule ng classes?";
        $taglish4 = "Pwede po ba installment payment sa enrollment?";

        $this->assertEquals('taglish', $this->service->detectLanguageStyle($taglish1));
        $this->assertEquals('taglish', $this->service->detectLanguageStyle($taglish2));
        $this->assertEquals('taglish', $this->service->detectLanguageStyle($taglish3));
        $this->assertEquals('taglish', $this->service->detectLanguageStyle($taglish4));
    }

    public function test_detects_pure_tagalog(): void
    {
        $tagalog1 = "Ano po ang mga kailangan para makapasok ang aking anak sa paaralan?";
        $tagalog2 = "Magandang araw po, nais ko pong magtanong tungkol sa pamantayan ng pagtataya.";

        $this->assertEquals('tagalog', $this->service->detectLanguageStyle($tagalog1));
        $this->assertEquals('tagalog', $this->service->detectLanguageStyle($tagalog2));
    }
}

