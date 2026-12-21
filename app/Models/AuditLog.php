<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = ['actor_id', 'action', 'subject_type', 'subject_id', 'context'];

    protected $casts = ['context' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Append only'));
        static::deleting(fn () => throw new \LogicException('Append only'));
    }
}
