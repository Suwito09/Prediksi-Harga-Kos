<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = ['user_id', 'action', 'object_type', 'object_id', 'before', 'after', 'result', 'ip'];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public static function record(?User $user, string $action, $object = null, $before = null, $after = null, string $result = 'ok'): void
    {
        static::create([
            'user_id' => $user?->id,
            'action' => $action,
            'object_type' => $object ? class_basename($object) : null,
            'object_id' => $object?->id,
            'before' => $before,
            'after' => $after,
            'result' => $result,
            'ip' => request()->ip(),
        ]);
    }
}
