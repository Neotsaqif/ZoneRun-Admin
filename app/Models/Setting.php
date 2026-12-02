<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Proposed defaults. Several are still open decisions in the PRD. */
    public const DEFAULTS = [
        'min_claim_area' => 2000,       // m²
        'auto_close_distance' => 40,    // m between last point and start
        'max_speed_kmh' => 25,          // above this a run is flagged
        'max_jump_m' => 150,            // largest gap between two GPS points
        'min_gps_accuracy' => 30,       // m, worse points count as low quality
        'route_delay_minutes' => 10,    // delay before others see a route
        'territory_decay_days' => 30,   // unused territory turns neutral
    ];

    public static function all_keyed(): array
    {
        // Numeric settings are cast to numbers. Anything non-numeric is kept as stored, so it never becomes 0 silently.
        return array_merge(self::DEFAULTS, self::pluck('value', 'key')
            ->map(fn($v) => is_numeric($v) ? $v + 0 : $v)
            ->all());
    }

    public static function get(string $key)
    {
        return self::all_keyed()[$key] ?? null;
    }
}
