<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Territory extends Model
{
    protected $fillable = ['user_id', 'activity_id', 'name', 'area', 'polygon', 'claimed_at'];

    protected function casts(): array
    {
        return [
            'polygon' => 'array',
            'area' => 'float',
            'claimed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }
}
