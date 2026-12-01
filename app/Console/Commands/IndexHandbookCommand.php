<?php

namespace App\Console\Commands;

use App\Services\Chatbot\HandbookIngestionService;
use Illuminate\Console\Command;

class IndexHandbookCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chatbot:index-handbook';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingest and index the CCA Student Handbook for the RAG chatbot knowledge base';

    /**
     * Execute the console command.
     */
    public function handle(HandbookIngestionService $ingestionService): int
    {
        $this->info('Starting CCA Student Handbook ingestion and semantic vector indexing...');

        $startTime = microtime(true);
        $result = $ingestionService->indexHandbook();
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        $totalChunks = $result['total_chunks'] ?? 0;
        $this->info("Successfully indexed {$totalChunks} chunks in {$duration} ms.");
        $this->table(
            ['Page', 'Title', 'Sections Chunked'],
            array_map(function ($page) {
                return [$page['page'], $page['title'], count($page['sections'])];
            }, $ingestionService->loadHandbookPages())
        );

        $this->info('Handbook knowledge base ready at: storage/' . HandbookIngestionService::INDEX_PATH);

        return self::SUCCESS;
    }
}
