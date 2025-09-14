<?php

// app/Models/Announcement.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Announcement extends Model
{
    protected $primaryKey = 'id';
    public $incrementing  = false;     // UUID, not auto-increment
    protected $keyType    = 'string';  // char(36)

    protected $fillable = [
        'id','title','date','description','image_path','archived_at'
    ];

    protected $casts = [
        'date'        => 'date',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'archived_at' => 'datetime',
    ];

    // Scopes
    public function scopeNotArchived($q) { return $q->whereNull('archived_at'); }
    public function scopeArchived($q)    { return $q->whereNotNull('archived_at'); }

    // Helpers
    public function archive(): void  { $this->update(['archived_at' => now()]); }
    public function restore(): void  { $this->update(['archived_at' => null]); }
    public function isArchived(): bool { return !is_null($this->archived_at); }

    // Accessor for Blade
    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }
}

