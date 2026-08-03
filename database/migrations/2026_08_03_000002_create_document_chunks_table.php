<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * WHAT THIS TABLE STORES:
     * When the background job streams the Gemini API response, it arrives in
     * small pieces called "chunks". Instead of buffering them all in memory,
     * we write each chunk here immediately as it arrives.
     *
     * The SSE streaming endpoint then reads from this table in order,
     * forwarding each chunk to the browser in real-time — giving the user
     * a live typewriter effect while the AI is still generating.
     */
    public function up(): void
    {
        Schema::create('document_chunks', function (Blueprint $table) {
            $table->id(); // Auto-incrementing ID

            // Links each chunk to its parent document.
            // Must be uuid type to match documents.id
            $table->uuid('document_id');

            $table->longText('chunk_text'); // The actual piece of text from Gemini

            // Tracks the order chunks were received (1, 2, 3, ...).
            // Essential for replaying them in the correct order to the browser.
            $table->integer('sequence');

            // Only created_at — we don't need updated_at since chunks never change.
            $table->timestamp('created_at')->useCurrent();

            // Foreign key constraint with cascade delete:
            // If the document is deleted, all its chunks are deleted too.
            $table->foreign('document_id')
                  ->references('id')
                  ->on('documents')
                  ->cascadeOnDelete();

            // Composite index: speeds up "give me all chunks for document X, in order"
            $table->index(['document_id', 'sequence']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_chunks');
    }
};
