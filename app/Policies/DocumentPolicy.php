<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/**
 * DocumentPolicy — Controls who can do what with a Document.
 *
 * Laravel automatically discovers this policy because it follows the
 * naming convention: DocumentPolicy → Document model.
 * No manual registration in AuthServiceProvider is needed in Laravel 11+.
 *
 * How it works:
 * In a controller you call:  $this->authorize('view', $document);
 * Laravel finds this policy, calls view($user, $document), and either:
 *   - Returns true  → request continues
 *   - Returns false → automatically throws a 403 Forbidden response
 *
 * RULE: Admins can do everything. Normal users only touch their own documents.
 */
class DocumentPolicy
{
    /**
     * Can this user VIEW this document?
     * Used by:  $this->authorize('view', $document)
     */
    public function view(User $user, Document $document): bool
    {
        // isAdmin() is the helper we added to the User model.
        // $document->user_id === $user->id checks ownership.
        return $user->isAdmin() || $document->user_id === $user->id;
    }

    /**
     * Can this user UPDATE (edit title/body) this document?
     * Used by:  $this->authorize('update', $document)
     */
    public function update(User $user, Document $document): bool
    {
        return $user->isAdmin() || $document->user_id === $user->id;
    }

    /**
     * Can this user DELETE this document?
     * Used by:  $this->authorize('delete', $document)
     */
    public function delete(User $user, Document $document): bool
    {
        return $user->isAdmin() || $document->user_id === $user->id;
    }
}
