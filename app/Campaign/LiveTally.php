<?php

namespace App\Campaign;

use App\Models\Campaign;
use App\Models\ResultForm;
use App\Models\TallyReadout;
use Illuminate\Support\Collection;

/**
 * Totals from verified forms only. A form that is still waiting or flagged is
 * counted as "in review", never as a result.
 */
class LiveTally
{
    /**
     * @return array{candidates: Collection, stations: int, verified: int, review: int, missing: int, cast: int, registered: int, rejected: int, centres: Collection}
     */
    public function for(Campaign $campaign): array
    {
        $stations = $campaign->stations()->with(['forms' => fn ($q) => $q->whereIn('status', [ResultForm::STATUS_PENDING, ResultForm::STATUS_FLAGGED, ResultForm::STATUS_VERIFIED])])->get();
        $candidates = $campaign->candidates;
        $votes = array_fill_keys($candidates->pluck('id')->map(fn ($id) => (string) $id)->all(), 0);
        $verified = $review = $cast = $rejected = 0;
        $centres = [];

        foreach ($stations as $station) {
            $centre = $centres[$station->centre] ??= ['centre' => $station->centre, 'stations' => 0, 'verified' => 0, 'ours' => 0, 'cast' => 0];
            $centre['stations']++;
            $form = $station->forms->firstWhere('status', ResultForm::STATUS_VERIFIED);

            if ($form) {
                $verified++;
                $figures = $form->finalFigures();
                foreach ($figures['candidates'] as $id => $n) {
                    $votes[$id] = ($votes[$id] ?? 0) + $n;
                }
                $cast += $figures['total'];
                $rejected += $figures['rejected'];
                $centre['verified']++;
                $centre['cast'] += $figures['total'];
                $centre['ours'] += $figures['candidates'][(string) $candidates->firstWhere('is_ours', true)?->id] ?? 0;
            } elseif ($station->forms->isNotEmpty()) {
                $review++;
            }

            $centres[$station->centre] = $centre;
        }

        $total = max(1, array_sum($votes));

        return [
            'candidates' => $candidates->map(fn ($c) => [
                'name' => $c->name,
                'ours' => $c->is_ours,
                'votes' => $votes[(string) $c->id] ?? 0,
                'share' => round(100 * ($votes[(string) $c->id] ?? 0) / $total, 1),
            ])->sortByDesc('votes')->values(),
            'stations' => $stations->count(),
            'verified' => $verified,
            'review' => $review,
            'missing' => $stations->count() - $verified - $review,
            'cast' => $cast,
            'rejected' => $rejected,
            'registered' => (int) $stations->sum('registered_voters'),
            'centres' => collect($centres)->values(),
        ];
    }

    /**
     * Compare a figure read out at the IEBC tally centre with our verified form.
     */
    public function compare(TallyReadout $readout): string
    {
        $form = $readout->station->forms()->where('status', ResultForm::STATUS_VERIFIED)->first();

        if ($form === null) {
            return TallyReadout::OUTCOME_NO_FORM;
        }

        return Figures::same($form->finalFigures(), $readout->figures) ? TallyReadout::OUTCOME_MATCH : TallyReadout::OUTCOME_MISMATCH;
    }
}
