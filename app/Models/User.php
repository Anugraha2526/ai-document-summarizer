<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // Gives this model createToken(), tokens(), etc.

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */

    // HasApiTokens  → Sanctum: lets us call $user->createToken('name')->plainTextToken
    // HasFactory    → lets us use User::factory() in tests and seeders
    // Notifiable    → lets us send notifications/emails to this user
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Mass-assignable fields.
     * Only these can be set via User::create([...]) or $user->fill([...]).
     * 'role' is included so the seeder can assign 'admin' directly.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * Hidden from JSON output — never expose password or remember_token in API responses.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Type casting — password is auto-hashed by Laravel when set,
     * so you never need to manually call Hash::make() on it in seeders.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /**
     * Convenience helper used in DocumentPolicy and controllers.
     * Instead of writing $user->role === 'admin' everywhere,
     * we write $user->isAdmin() — cleaner and refactor-safe.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * A user has many documents.
     * Allows: $user->documents, $user->documents()->where(...)->get()
     */
    public function documents()
    {
        return $this->hasMany(Document::class);
    }
}
