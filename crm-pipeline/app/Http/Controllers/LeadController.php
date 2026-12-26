<?php
namespace App\Http\Controllers;
use App\Models\Lead;
use App\Services\LeadPipeline;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'stage' => ['sometimes', Rule::in(array_keys(LeadPipeline::TRANSITIONS))],
            'q' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Lead::where('owner_id', $request->user()->id);
        if (isset($data['stage'])) $query->where('stage', $data['stage']);
        if (isset($data['q'])) {
            $term = '%'.$data['q'].'%';
            $query->where(fn ($q) => $q->where('company', 'like', $term)->orWhere('contact_name', 'like', $term));
        }
        return $query->latest('id')->paginate((int) ($data['per_page'] ?? 20));
    }

    public function store(Request $request, LeadPipeline $pipeline)
    {
        $data = $request->validate([
            'company' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'email', 'max:255'],
            'estimated_value_cents' => ['sometimes', 'integer', 'min:0', 'max:100000000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        return response()->json($pipeline->create($request->user()->id, $data), 201);
    }

    public function show(Request $request, int $id)
    {
        return Lead::where('owner_id', $request->user()->id)->whereKey($id)->with('activities')->firstOrFail();
    }

    public function transition(Request $request, int $id, LeadPipeline $pipeline)
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(LeadPipeline::TRANSITIONS))],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        return $pipeline->advance($request->user()->id, $id, $data['stage'], $data['reason'] ?? null);
    }

    public function summary(Request $request)
    {
        $rows = Lead::where('owner_id', $request->user()->id)
            ->selectRaw('stage, COUNT(*) as lead_count, SUM(estimated_value_cents) as total_value_cents')
            ->groupBy('stage')->get()->keyBy('stage');
        return response()->json(['stages' => collect(array_keys(LeadPipeline::TRANSITIONS))->map(fn ($stage) => [
            'stage' => $stage,
            'lead_count' => (int) ($rows[$stage]->lead_count ?? 0),
            'total_value_cents' => (int) ($rows[$stage]->total_value_cents ?? 0),
        ])->values()]);
    }
}
