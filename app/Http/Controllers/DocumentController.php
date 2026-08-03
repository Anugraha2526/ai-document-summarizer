<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Jobs\SummarizeDocumentJob;
use App\Models\Document;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    // AuthorizesRequests provides $this->authorize() which calls the DocumentPolicy.
    // In Laravel 12 the base Controller is empty, so we include this trait explicitly.
    use AuthorizesRequests;
    /**
     * INDEX — GET /api/documents
     * Paginated list, filterable by ?status=pending|processing|completed|failed
     *
     * Business rules:
     *  - Normal users → see only THEIR documents
     *  - Admin users  → see ALL documents
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // Start building the query.
        // If admin, query all documents. Otherwise, scope to this user's documents.
        $query = $user->isAdmin()
            ? Document::query()
            : Document::where('user_id', $user->id);

        // Optional ?status= filter.
        // e.g. GET /api/documents?status=completed
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Always return newest first.
        $query->latest();

        // paginate(10) returns 10 items per page.
        // The client can request ?page=2, ?page=3, etc.
        // Laravel automatically adds pagination metadata (total, last_page, etc.)
        $documents = $query->paginate(10);

        return response()->json($documents, 200);
    }

    /**
     * STORE — POST /api/documents
     * Validates input, saves record as 'pending', returns 202 Accepted.
     *
     * Returns 202 (not 201) because the resource is not yet complete —
     * the summarization happens asynchronously in the background.
     */
    public function store(StoreDocumentRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        // Create the document and associate it with the authenticated user.
        // ownership is determined from the token — NEVER from the request body.
        $document = Document::create([
            'user_id' => $user->id,
            'title'   => $request->title,
            'body'    => $request->body,
            'status'  => 'pending',
        ]);

        // Dispatch the background summarization job
        SummarizeDocumentJob::dispatch($document);

        return response()->json([
            'message'  => 'Document submitted. Summarization has been queued.',
            'document' => $document,
        ], 202);
    }

    /**
     * SHOW — GET /api/documents/{document}
     * Returns a single document. Owner or admin only.
     *
     * Route model binding: Laravel automatically finds Document by UUID
     * from the URL and injects it — no manual Document::find() needed.
     */
    public function show(Request $request, Document $document): JsonResponse
    {
        // authorize() calls DocumentPolicy::view($user, $document).
        // Throws 403 if the policy returns false.
        $this->authorize('view', $document);

        return response()->json($document, 200);
    }

    /**
     * UPDATE — PATCH /api/documents/{document}
     * Updates title and/or body. If body changes, resets summarization state.
     */
    public function update(UpdateDocumentRequest $request, Document $document): JsonResponse
    {
        $this->authorize('update', $document);

        $bodyChanged = $request->has('body') && $request->body !== $document->body;

        // Update whichever fields were sent.
        $document->fill($request->only('title', 'body'));

        // If the body changed, the old summary is no longer valid.
        // Reset everything so it gets re-summarized by the queue.
        if ($bodyChanged) {
            $document->summary = null;
            $document->error   = null;
            $document->status  = 'pending';
        }

        $document->save();

        if ($bodyChanged) {
            // Re-dispatch the background summarization job
            SummarizeDocumentJob::dispatch($document);
        }

        return response()->json([
            'message'  => $bodyChanged
                ? 'Document updated. Summarization has been re-queued.'
                : 'Document updated.',
            'document' => $document,
        ], 200);
    }

    /**
     * DESTROY — DELETE /api/documents/{document}
     * Deletes the document. Owner or admin only.
     * Returns 204 No Content — standard for successful deletion with no body.
     */
    public function destroy(Request $request, Document $document): JsonResponse
    {
        $this->authorize('delete', $document);

        $document->delete();

        // 204 means "success, nothing to return".
        // The response body is intentionally empty.
        return response()->json(null, 204);
    }

    /**
     * STREAM SUMMARY — GET /api/documents/{document}/summary/stream
     * Server-Sent Events (SSE) streaming endpoint.
     */
    public function streamSummary(Document $document)
    {
        // Authorize using DocumentPolicy (same permission as viewing the document)
        $this->authorize('view', $document);

        return response()->stream(function () use ($document) {
            $lastSentSequence = 0;

            // SSE standard requires printing event data with "data: <content>\n\n"
            while (true) {
                // If client disconnects (close tab / browser stops pulling), abort loop to save memory
                if (connection_aborted()) {
                    break;
                }

                // Fetch latest state from PostgreSQL database
                $document->refresh();

                // Retrieve new chunks that have been generated since last stream loop
                $chunks = $document->chunks()
                    ->where('sequence', '>', $lastSentSequence)
                    ->orderBy('sequence')
                    ->get();

                foreach ($chunks as $chunk) {
                    echo "data: " . json_encode([
                        'status' => 'processing',
                        'chunk'  => $chunk->chunk_text,
                    ]) . "\n\n";

                    $lastSentSequence = $chunk->sequence;
                }

                // If document is fully finalized
                if ($document->status === 'completed') {
                    echo "data: " . json_encode([
                        'status'  => 'completed',
                        'summary' => $document->summary,
                    ]) . "\n\n";
                    break;
                }

                // If job failed with an error
                if ($document->status === 'failed') {
                    echo "data: " . json_encode([
                        'status' => 'failed',
                        'error'  => $document->error,
                    ]) . "\n\n";
                    break;
                }

                // Send heartbeat check if no chunks were printed this run
                if ($chunks->isEmpty()) {
                    echo "data: " . json_encode([
                        'status' => $document->status,
                    ]) . "\n\n";
                }

                // Flush buffers immediately to send data over the wire without buffering
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();

                // Poll every 1 second
                sleep(1);
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'Connection'        => 'keep-alive',
            'X-Accel-Buffering' => 'no', // Tells Nginx not to buffer this response
        ]);
    }
}
