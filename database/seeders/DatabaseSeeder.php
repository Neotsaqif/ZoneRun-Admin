<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Report;
use App\Models\Setting;
use App\Models\Territory;
use App\Models\TerritoryClaim;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    // Sample data around Purwokerto. Replace with real data later.
    private const CENTER = [-7.4244, 109.2302];

    public function run(): void
    {
        mt_srand(26);

        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        $admin = User::create([
            'name' => 'ZoneRun Admin',
            'email' => 'admin@zonerun.test',
            'password' => 'password',
            'role' => 'admin',
            'color' => '#12332A',
        ]);

        $names = ['Raka', 'Dina', 'Bimo', 'Sari', 'Fajar', 'Intan', 'Yoga', 'Lestari', 'Arga', 'Mita', 'Dimas', 'Nanda'];
        $colors = ['#E5484D', '#3E63DD', '#E8A317', '#8E4EC6', '#12A594', '#D6409F', '#6E56CF', '#46A758', '#F76B15', '#0091FF', '#AB6400', '#00A2C7'];

        $runners = [];
        foreach ($names as $i => $name) {
            // created_at is not mass-assignable, so it is set with forceFill() before saving.
            $runner = new User([
                'name' => $name . ' ' . ['Pratama', 'Wulandari', 'Santoso', 'Utami'][$i % 4],
                'email' => strtolower($name) . '@example.test',
                'password' => 'password',
                'color' => $colors[$i],
            ]);
            $runner->forceFill(['created_at' => now()->subDays(mt_rand(1, 40))])->save();
            $runners[] = $runner;
        }

        $flaggedActivities = [];

        foreach ($runners as $runner) {
            for ($n = 0; $n < mt_rand(2, 4); $n++) {
                $radius = mt_rand(140, 330);
                $center = [
                    self::CENTER[0] + (mt_rand(-1800, 1800) / 111320),
                    self::CENTER[1] + (mt_rand(-1800, 1800) / 111320),
                ];
                $ring = $this->blob($center, $radius, 24);
                $area = $this->area($ring);
                $distance = $this->perimeter($ring);

                $cheat = mt_rand(1, 14) === 1; // a few suspicious runs
                $duration = (int) ($distance / ($cheat ? 9.5 : mt_rand(25, 38) / 10));
                $start = now()->subDays(mt_rand(0, 13))->setTime(mt_rand(5, 18), mt_rand(0, 59));

                $activity = Activity::create([
                    'user_id' => $runner->id,
                    'started_at' => $start,
                    'ended_at' => $start->copy()->addSeconds($duration),
                    'distance' => $distance,
                    'duration' => $duration,
                    'steps' => (int) ($distance * 1.25),
                    'calories' => round($distance / 1000 * 62, 2),
                    'status' => 'completed',
                    'validation_status' => $cheat ? 'flagged' : 'valid',
                    'flag_reason' => $cheat ? 'Average speed looks like a vehicle' : null,
                ]);

                $rows = [];
                foreach ($ring as $seq => [$lat, $lng]) {
                    $rows[] = [
                        'activity_id' => $activity->id,
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'sequence' => $seq + 1,
                        'accuracy' => mt_rand(40, 140) / 10,
                        'speed' => $cheat ? 9.5 + mt_rand(0, 20) / 10 : mt_rand(25, 40) / 10,
                        'recorded_at' => $start->copy()->addSeconds((int) ($duration / 24 * $seq)),
                    ];
                }
                DB::table('route_points')->insert($rows);

                $polygon = ['type' => 'Polygon', 'coordinates' => [array_map(
                    fn($p) => [$p[1], $p[0]],
                    [...$ring, $ring[0]]
                )]];

                if ($cheat) {
                    TerritoryClaim::create([
                        'user_id' => $runner->id,
                        'activity_id' => $activity->id,
                        'area' => $area,
                        'polygon' => $polygon,
                        'status' => 'pending',
                        'flag_reason' => 'Held for review: speed above the limit',
                    ]);
                    $flaggedActivities[] = $activity;
                } else {
                    $t = Territory::create([
                        'user_id' => $runner->id,
                        'activity_id' => $activity->id,
                        'area' => $area,
                        'polygon' => $polygon,
                        'claimed_at' => $start->copy()->addSeconds($duration),
                    ]);
                    TerritoryClaim::create([
                        'user_id' => $runner->id,
                        'activity_id' => $activity->id,
                        'territory_id' => $t->id,
                        'area' => $area,
                        'polygon' => $polygon,
                        'status' => 'accepted',
                        'reviewed_at' => $start,
                        'reviewed_by' => $admin->id,
                    ]);
                }
            }
        }

        // One extra pending claim (a tiny loop) and one rejected claim for the demo.
        $tiny = $this->blob([self::CENTER[0] + 0.004, self::CENTER[1] - 0.003], 28, 12);
        TerritoryClaim::create([
            'user_id' => $runners[3]->id,
            'area' => $this->area($tiny),
            'status' => 'pending',
            'flag_reason' => 'Held for review: close to the minimum area',
            'polygon' => ['type' => 'Polygon', 'coordinates' => [array_map(fn($p) => [$p[1], $p[0]], [...$tiny, $tiny[0]])]],
        ]);
        TerritoryClaim::create([
            'user_id' => $runners[5]->id,
            'area' => $this->area($tiny),
            'status' => 'rejected',
            'reject_reason' => 'GPS jumped between two points',
            'reviewed_at' => now()->subDay(),
            'reviewed_by' => $admin->id,
            'polygon' => ['type' => 'Polygon', 'coordinates' => [array_map(fn($p) => [$p[1], $p[0]], [...$tiny, $tiny[0]])]],
        ]);

        $types = ['gps_cheat', 'vehicle', 'harassment', 'other'];
        foreach ([0, 1, 2, 3] as $k) {
            Report::create([
                'reporter_id' => $runners[$k + 4]->id,
                'reported_user_id' => $runners[$k]->id,
                'activity_id' => ($flaggedActivities[$k] ?? null)?->id,
                'type' => $types[$k],
                'details' => ['Teleported across the river mid-run.', 'Was clearly on a motorbike.', 'Repeated rude messages in the group.', 'Territory name is offensive.'][$k],
            ]);
        }
    }

    /** Irregular loop of $count points around $center, roughly $radius metres out. */
    private function blob(array $center, float $radius, int $count): array
    {
        $pts = [];
        for ($i = 0; $i < $count; $i++) {
            $angle = 2 * M_PI * $i / $count;
            $r = $radius * (0.72 + mt_rand(0, 56) / 100);
            $pts[] = [
                $center[0] + ($r * sin($angle)) / 111320,
                $center[1] + ($r * cos($angle)) / (111320 * cos(deg2rad($center[0]))),
            ];
        }

        return $pts;
    }

    private function xy(array $p, float $lat0): array
    {
        return [$p[1] * 111320 * cos(deg2rad($lat0)), $p[0] * 111320];
    }

    private function area(array $ring): float
    {
        $sum = 0;
        $n = count($ring);
        for ($i = 0; $i < $n; $i++) {
            [$x1, $y1] = $this->xy($ring[$i], $ring[0][0]);
            [$x2, $y2] = $this->xy($ring[($i + 1) % $n], $ring[0][0]);
            $sum += $x1 * $y2 - $x2 * $y1;
        }

        return round(abs($sum) / 2, 2);
    }

    private function perimeter(array $ring): float
    {
        $sum = 0;
        $n = count($ring);
        for ($i = 0; $i < $n; $i++) {
            [$x1, $y1] = $this->xy($ring[$i], $ring[0][0]);
            [$x2, $y2] = $this->xy($ring[($i + 1) % $n], $ring[0][0]);
            $sum += hypot($x2 - $x1, $y2 - $y1);
        }

        return round($sum, 2);
    }
}
