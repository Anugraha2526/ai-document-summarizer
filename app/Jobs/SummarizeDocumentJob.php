<?php

namespace App\Jobs;

use App\Events\SummarizationFinished;
use App\Models\Document;
use App\Services\GeminiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SummarizeDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The document instance.
     */
    public Document $document;

    /**
     * Create a new job instance.
     */
    public function __construct(Document $document)
    {
        // SerializesModels trait only stores the UUID primary key in the queue database.
        // When the job runs later, Laravel automatically fetches the fresh model from the DB.
        $this->document = $document;
    }

    /**
     * Execute the job.
     */
    public function handle(GeminiService $geminiService): void
    {
        // 1. Immediately update status to 'processing' before calling Gemini.
        // This lets the client know the job is actively running in the background.
        $this->document->update([
            'status' => 'processing',
            'error'  => null,
        ]);

        try {
            // Delete old chunks if any (e.g. on re-run)
            $this->document->chunks()->delete();

            // 2. Call the Gemini API via our service class
            $summary = $geminiService->summarize($this->document->body);

            // Split the summary content into word chunks to stream
            $words = preg_split('/\s+/u', $summary);
            $chunkSize = 6; // 6 words per chunks
            $chunks = array_chunk($words, $chunkSize);

            foreach ($chunks as $index => $chunkWords) {
                \App\Models\DocumentChunk::create([
                    'document_id' => $this->document->id,
                    'chunk_text'  => implode(' ', $chunkWords) . ' ',
                    'sequence'    => $index + 1,
                ]);
                // Simulate generation speed so SSE client gets a smooth stream
                usleep(150000); 
            }

            // 3. Dispatch success event
            SummarizationFinished::dispatch($this->document, $summary, false);

        } catch (Throwable $e) {
            // 4. Handle failure cleanly and dispatch failed event
            SummarizationFinished::dispatch($this->document, null, true, $e->getMessage());
            
            // Re-throw exception so the queue runner knows the job failed
            throw $e;
        }
    }
}
