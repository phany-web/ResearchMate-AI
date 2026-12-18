<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ResearchProject extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];
    protected function casts(): array
    {
        return ['start_date' => 'date', 'deadline' => 'date', 'cloud_processing_allowed' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $project) => $project->uuid ??= (string) Str::uuid());
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class, 'project_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members', 'project_id', 'user_id')->withPivot('role');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'project_id');
    }
}
