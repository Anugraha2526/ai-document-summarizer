<?php

namespace App\Events;

use App\Models\Document;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * SummarizationFinished
 *
 * This event is fired by SummarizeDocumentJob when it completes —
 * whether successfully or with an error.
 *
 * An event is just a plain data container ("something happened").
 * It carries data but does NO work itself.
 * The Listener (UpdateDocumentStatus) is what reacts to it.
 *
 * Traits explained:
 *  - Dispatchable     → adds the static ::dispatch() helper so you can call
 *                       SummarizationFinished::dispatch($doc, $summary)
 *  - SerializesModels → if the event is queued, Eloquent models are
 *                       serialized/deserialized safely (stores ID, re-fetches from DB)
 */
class SummarizationFinished
{
    use Dispatchable, SerializesModels;

    /**
     * @param  Document    $document  The document that was processed
     * @param  string|null $summary   The generated summary (null if failed)
     * @param  bool        $failed    Whether the job failed
     * @param  string|null $error     Error message if failed
     */
    public function __construct(
        public readonly Document $document,
        public readonly ?string  $summary,
        public readonly bool     $failed = false,
        public readonly ?string  $error  = null,
    ) {}
}
