<?php

namespace App\Http\Controllers\CampaignBackend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function index(Request $request): View
    {
        $campaign = $request->user()->campaign;
        $filters = $request->validate([
            'category' => ['nullable', Rule::in(config('civic.categories'))],
            'centre' => ['nullable', Rule::in($campaign->centres())],
        ]);

        return view('campaign.issues', [
            'campaign' => $campaign,
            'filters' => $filters,
            'issues' => $campaign->issues()
                ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
                ->when($filters['centre'] ?? null, fn ($q, $c) => $q->where('centre', $c))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }
}
