<?php

namespace App\Listeners;

use App\Events\SummarizationFinished;

/**
 * UpdateDocumentStatus
 *
 * Listens for the SummarizationFinished event and persists
 * the result to the database.
 *
 * WHY separate this from the Job?
 * Single Responsibility: the Job's job is to call Gemini.
 * The Listener's job is to persist the result.
 * If you later want to also send an email on completion, you add
 * a second listener — you don't touch the Job at all.
 *
 * Laravel auto-discovers this listener because it's registered
 * in the EventServiceProvider (see bootstrap/app.php in Laravel 12).
 */
class UpdateDocumentStatus
{
    /**
     * Handle the SummarizationFinished event.
     *
     * The $event parameter is automatically injected by Laravel
     * with the exact event object that was dispatched.
     */
    public function handle(SummarizationFinished $event): void
    {
        $document = $event->document;

        if ($event->failed) {
            // Summarization failed — store the error and mark as failed.
            // The summary stays null.
            $document->update([
                'status' => 'failed',
                'error'  => $event->error,
            ]);
        } else {
            // Success — store the summary, clear any old error, mark complete.
            $document->update([
                'status'  => 'completed',
                'summary' => $event->summary,
                'error'   => null,
            ]);
        }
    }
}
