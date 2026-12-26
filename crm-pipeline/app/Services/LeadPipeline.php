<?php
namespace App\Services;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LeadPipeline
{
    public const TRANSITIONS = [
        'new' => ['qualified', 'lost'],
        'qualified' => ['proposal', 'lost'],
        'proposal' => ['won', 'lost'],
        'won' => [],
        'lost' => [],
    ];

    public function create(int $ownerId, array $data): Lead
    {
        return DB::transaction(function () use ($ownerId, $data) {
            $lead = Lead::create($data + ['owner_id' => $ownerId, 'stage' => 'new']);
            $lead->activities()->create(['from_stage' => null, 'to_stage' => 'new', 'reason' => 'Lead created']);
            return $lead->load('activities');
        });
    }

    public function advance(int $ownerId, int $id, string $next, ?string $reason): Lead
    {
        return DB::transaction(function () use ($ownerId, $id, $next, $reason) {
            $lead = Lead::where('owner_id', $ownerId)->whereKey($id)->lockForUpdate()->firstOrFail();
            $current = $lead->stage;
            if (!in_array($next, self::TRANSITIONS[$current] ?? [], true)) {
                throw ValidationException::withMessages(['stage' => ["Cannot move from {$current} to {$next}."]]);
            }
            // Compare-and-set prevents a concurrent stale state transition.
            $updated = Lead::whereKey($id)->where('owner_id', $ownerId)->where('stage', $current)->update(['stage' => $next]);
            if ($updated !== 1) {
                throw ValidationException::withMessages(['stage' => ['Lead changed. Reload before retrying.']]);
            }
            $lead->activities()->create(['from_stage' => $current, 'to_stage' => $next, 'reason' => $reason]);
            return $lead->refresh()->load('activities');
        }, 3);
    }
}
