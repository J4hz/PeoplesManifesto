<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Http\Controllers\Controller;
use App\Models\CampaignPerson;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeopleController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;
        $filters = $request->validate([
            'role' => ['nullable', Rule::in([CampaignPerson::ROLE_SUPPORTER, CampaignPerson::ROLE_VOLUNTEER])],
            'centre' => ['nullable', Rule::in($campaign->centres())],
        ]);

        return view('campaign.people', [
            'campaign' => $campaign,
            'filters' => $filters,
            'people' => $campaign->people()
                ->when($filters['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
                ->when($filters['centre'] ?? null, fn ($q, $c) => $q->where('centre', $c))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
        ]);
    }
}
