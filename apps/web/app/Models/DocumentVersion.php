<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentVersion extends Model
{
    use HasFactory;
    protected $guarded = [];
    public function pages(): HasMany
    {
        return $this->hasMany(DocumentPage::class);
    }
    public function chunks(): HasMany
    {
        return $this->hasMany(DocumentChunk::class);
    }
}
