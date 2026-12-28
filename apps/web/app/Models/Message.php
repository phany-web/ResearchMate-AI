<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected static function booted(): void
    {
        static::creating(fn (self $message) => $message->uuid ??= (string) Str::uuid());
    }
}
