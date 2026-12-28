<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DocumentChunk extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
    protected static function booted(): void
    {
        static::creating(fn (self $chunk) => $chunk->uuid ??= (string) Str::uuid());
    }
}
