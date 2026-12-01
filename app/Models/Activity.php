<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    protected $fillable = [
        'user_id', 'started_at', 'ended_at', 'distance', 'duration', 'steps',
        'calories', 'status', 'validation_status', 'flag_reason',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'distance' => 'float',
            'calories' => 'float',
        ];
    }

    /** Seconds per kilometre. Derived, never stored. */
    protected function pace(): Attribute
    {
        return Attribute::get(
            fn () => $this->distance > 0 ? (int) round($this->duration / ($this->distance / 1000)) : null
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function routePoints(): HasMany
    {
        return $this->hasMany(RoutePoint::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(TerritoryClaim::class);
    }
}
