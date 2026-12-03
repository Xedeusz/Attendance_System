<?php

namespace App\Services;

use App\Models\Branch;
use Illuminate\Support\Collection;

/**
 * Resolves which active, attendance-enabled branch contains a device-reported location.
 *
 * Every branch configured in Branch Management with an active status, coordinates and a
 * positive radius is eligible. Attendance is never restricted to the employee's assigned
 * branch: the assigned branch only drives the working schedule and holiday policy.
 */
class BranchGeofenceService
{
    public const MESSAGES = [
        'within_geofence' => 'Within Allowed Radius',
        'outside_geofence' => 'You are currently outside the permitted attendance radius of all available LIMCOMA branches. Please move within an authorized branch\'s geofence before continuing.',
        'branch_not_verified' => 'The selected branch does not match your current location. Choose one of the detected branches and try again.',
        'location_unavailable' => 'Location access is required to verify that you are within an authorized LIMCOMA branch.',
        'location_error' => 'Unable to determine your current location. Please enable location services and try again.',
        'stale_location' => 'Your location reading is out of date. Waiting for a fresh reading…',
        'accuracy_insufficient' => 'Your reported location accuracy is not precise enough to verify a branch geofence. Move to an open area and try again.',
        'no_branches' => 'No active branch has attendance geofencing configured. Contact HR.',
    ];

    public function __construct(private GeofencingService $geofencing) {}

    /** @return Collection<int, Branch> */
    public function eligible(): Collection
    {
        return Branch::query()
            ->where('status', 'active')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereNotNull('geofence_radius_meters')
            ->where('geofence_radius_meters', '>', 0)
            ->orderBy('branch_name')
            ->orderBy('id')
            ->get();
    }

    /** @return array{branch_id: int, branch_code: ?string, branch_name: string, latitude: float, longitude: float, radius: int, accuracy_limit: string, max_age_seconds: int, policy: string} */
    public function snapshot(Branch $branch): array
    {
        return [
            'branch_id' => $branch->id,
            'branch_code' => $branch->branch_code,
            'branch_name' => $branch->branch_name,
            'latitude' => (float) $branch->latitude,
            'longitude' => (float) $branch->longitude,
            'radius' => (int) $branch->geofence_radius_meters,
            'accuracy_limit' => (string) config('attendance.max_accuracy_meters'),
            'max_age_seconds' => (int) config('attendance.location_max_age_seconds'),
            'policy' => config('attendance.policy_version'),
        ];
    }

    /** Identifies the branch configuration a capture started with, so a config change forces a fresh capture. */
    public function configurationHash(): string
    {
        return hash('sha256', json_encode(
            $this->eligible()->map(fn (Branch $branch): array => $this->snapshot($branch))->all(),
            JSON_PRESERVE_ZERO_FRACTION
        ));
    }

    /**
     * Evaluates the reported location against every eligible branch geofence.
     *
     * @param  array<string, mixed>  $location
     * @return array{status: string, validated: bool, distance: ?float, branch: ?array<string, mixed>, matches: list<array<string, mixed>>, nearest: ?array<string, mixed>, requested_branch_id: ?int, message: string}
     */
    public function detect(array $location, int $nowMs, ?int $requestedBranchId = null): array
    {
        $branches = $this->eligible();
        if ($branches->isEmpty()) {
            return $this->result('no_branches');
        }

        $locationCheck = $this->geofencing->evaluate($this->snapshot($branches->first()), $location, $nowMs);
        if (array_key_exists($locationCheck['status'], self::MESSAGES) && ! in_array($locationCheck['status'], ['within_geofence', 'outside_geofence'], true)) {
            return $this->result($locationCheck['status']);
        }

        $matches = [];
        $nearest = null;
        $nearestDistance = null;
        foreach ($branches as $branch) {
            $snapshot = $this->snapshot($branch);
            $evaluation = $this->geofencing->evaluate($snapshot, $location, $nowMs);
            if ($evaluation['distance'] !== null && ($nearestDistance === null || $evaluation['distance'] < $nearestDistance)) {
                $nearest = [...$snapshot, 'distance' => $evaluation['distance']];
                $nearestDistance = $evaluation['distance'];
            }
            if ($evaluation['validated']) {
                $matches[] = [...$snapshot, 'distance' => $evaluation['distance']];
            }
        }

        usort($matches, fn (array $first, array $second): int => [$first['distance'], $first['branch_id']] <=> [$second['distance'], $second['branch_id']]);
        if ($matches === []) {
            return $this->result('outside_geofence', null, [], $nearest, $nearestDistance, $requestedBranchId);
        }

        $selected = $requestedBranchId === null
            ? $matches[0]
            : collect($matches)->firstWhere('branch_id', $requestedBranchId);
        if ($selected === null) {
            return $this->result('branch_not_verified', null, $matches, $nearest, $matches[0]['distance'], $requestedBranchId);
        }

        return $this->result('within_geofence', $selected, $matches, $nearest, $selected['distance'], $requestedBranchId);
    }

    /**
     * @param  array<string, mixed>|null  $branch
     * @param  list<array<string, mixed>>  $matches
     * @param  array<string, mixed>|null  $nearest
     * @return array{status: string, validated: bool, distance: ?float, branch: ?array<string, mixed>, matches: list<array<string, mixed>>, nearest: ?array<string, mixed>, requested_branch_id: ?int, message: string}
     */
    private function result(string $status, ?array $branch = null, array $matches = [], ?array $nearest = null, ?float $distance = null, ?int $requestedBranchId = null): array
    {
        return [
            'status' => $status,
            'validated' => $status === 'within_geofence',
            'distance' => $distance,
            'branch' => $branch,
            'matches' => $matches,
            'nearest' => $nearest,
            'requested_branch_id' => $requestedBranchId,
            'message' => self::MESSAGES[$status] ?? 'The reported location could not be verified.',
        ];
    }
}
