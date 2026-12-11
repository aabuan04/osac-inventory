<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = [];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array'];

    public static function record($action, Model $record, $old = null, $new = null, $reason = null)
    {
        return static::create([
            'user_id'    => auth()->id(),
            'action'     => $action,
            'model'      => class_basename($record),
            'model_id'   => $record->id,
            'old_values' => $old,
            'new_values' => $new,
            'reason'     => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
        ]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
