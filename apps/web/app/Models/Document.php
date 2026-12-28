<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Document extends Model
{
    use HasFactory;
    use SoftDeletes;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
    protected static function booted(): void
    {
        static::creating(fn (self $document) => $document->uuid ??= (string) Str::uuid());
    }
    public function project(): BelongsTo
    {
        return $this->belongsTo(ResearchProject::class, 'project_id');
    }
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }
}
