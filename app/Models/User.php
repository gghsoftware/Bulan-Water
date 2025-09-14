<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'public_id', 'role', 'status', 'email', 'password_hash',
        'last_name', 'first_name', 'middle_name', 'suffix', 'full_name',
        'phone', 'address', 'avatar_attachment_id', 'archived_at',
    ];

    protected $hidden = ['password_hash', 'id'];

    protected $casts = [
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'archived_at' => 'datetime',
    ];

    
    // --- Auth wiring ---
    public function getAuthPassword() { return $this->password_hash; }
    public function getAuthIdentifierName() { return 'public_id'; }
    public function getAuthIdentifier() { return $this->public_id; }
    public function getRouteKeyName(): string { return 'public_id'; }

    public function setPublicIdAttribute($value): void
    {
        $this->attributes['public_id'] = $value !== null ? strtoupper($value) : null;
    }

    // Helpers
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isServiceWorker(): bool { return $this->role === 'service_worker'; }
    public function isArchived(): bool { return !is_null($this->archived_at); }

    // Scopes
    public function scopeNotArchived(Builder $q): Builder
    {
        return $q->whereNull('archived_at');
    }
    public function scopeArchived(Builder $q): Builder
    {
        return $q->whereNotNull('archived_at');
    }
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'active');
    }
    public function scopeRole(Builder $q, string $role): Builder
    {
        return $q->where('role', $role);
    }

    // Archive / Restore
    public function archive(): void
    {
        $this->update(['archived_at' => now()]);
    }
    public function restoreArchive(): void
    {
        $this->update(['archived_at' => null]);
    }

    // Optional: prevent accidental physical deletes via Eloquent
    public function forceDelete()
    {
        return parent::delete();
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            if (empty($user->id)) {
                $user->id = random_bytes(16);
            }
        });

        // If someone calls $user->delete(), treat it as archive
        static::deleting(function (self $user) {
            if (is_null($user->archived_at)) {
                $user->archive();
                return false; // cancel physical delete
            }
        });
    }
}
