<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Document extends Model
{
    use HasFactory, HasUuids;

    /*
    |--------------------------------------------------------------------------
    | UUID Primary Key Configuration
    |--------------------------------------------------------------------------
    |
    | By default, Laravel Eloquent expects an auto-incrementing integer 'id'.
    | We override that here because our documents table uses UUIDs.
    |
    | HasUuids trait: automatically generates a UUID v7 when creating a record.
    | $incrementing = false: tells Eloquent not to treat the PK as an integer.
    | $keyType = 'string': tells Eloquent the PK is a string type.
    |
    */
    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * These fields can be mass-assigned via Document::create([...]).
     * 'summary', 'status', and 'error' are NOT here intentionally —
     * those are only ever written by the background job, not user input.
     * (We set status in the controller manually, not via mass assignment.)
     */
    protected $fillable = [
        'user_id',
        'title',
        'body',
        'summary',
        'status',
        'error',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Each document belongs to one user.
     * Allows: $document->user->name
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Each document has many chunks (pieces of the streaming AI response).
     * Ordered by sequence so we replay them in the correct order.
     * Allows: $document->chunks, $document->chunks()->count()
     */
    public function chunks()
    {
        return $this->hasMany(DocumentChunk::class)->orderBy('sequence');
    }
}
