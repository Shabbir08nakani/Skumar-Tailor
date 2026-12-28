<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_id', 'details', 'ip_address'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    /** Never pass passwords or other secrets in $details. */
    public static function record(string $action, ?int $subjectId = null, array $details = []): void
    {
        static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_id' => $subjectId,
            'details' => $details ?: null,
            'ip_address' => request()->ip(),
        ]);
    }
}
