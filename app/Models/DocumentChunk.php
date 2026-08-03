<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentChunk extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Timestamps Configuration
    |--------------------------------------------------------------------------
    |
    | By default, Laravel expects both created_at AND updated_at columns.
    | Our document_chunks table only has created_at (chunks never change).
    | Setting $timestamps = false tells Eloquent not to touch timestamps at all
    | when inserting — we use a database DEFAULT of NOW() instead.
    |
    */
    public $timestamps = false;

    /**
     * These fields are written by the background job as chunks arrive
     * from the Gemini streaming API.
     */
    protected $fillable = [
        'document_id', // UUID of the parent document
        'chunk_text',  // The actual piece of AI-generated text
        'sequence',    // Integer order (1, 2, 3, ...) for replay ordering
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Each chunk belongs to one document.
     * Allows: $chunk->document->title
     */
    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}
