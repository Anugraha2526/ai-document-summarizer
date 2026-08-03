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
     * Each row is one document submitted by a user for AI summarization.
     */
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            // UUID as primary key — harder to guess than sequential integers.
            // This means URLs like /api/documents/550e8400-e29b-41d4-a716-446655440000
            // instead of /api/documents/1, /api/documents/2 — more secure.
            $table->uuid('id')->primary();

            // Foreign key linking this document to the user who created it.
            // cascadeOnDelete() means: if the user is deleted, their documents are too.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title');      // Short title for the document
            $table->longText('body');     // The full text content (validated ≤ 5000 words)
            $table->longText('summary')->nullable(); // Filled in after summarization
            
            // Tracks the lifecycle of summarization:
            // pending    → just created, waiting in queue
            // processing → the background job is running
            // completed  → summary generated successfully
            // failed     → something went wrong (error stored below)
            $table->string('status')->default('pending');
            
            $table->text('error')->nullable(); // Error message if summarization failed

            $table->timestamps(); // created_at and updated_at

            // Composite index: speeds up queries that filter by both user and status
            // e.g. "show me all pending documents for user 5"
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     * Called when you run: php artisan migrate:rollback
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
