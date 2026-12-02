<?php

namespace App\Campaign;

use App\Models\PollingStation;

/**
 * Result figures in one shape everywhere: votes per candidate id, rejected
 * ballots and total votes cast, all whole numbers.
 */
class Figures
{
    /**
     * @param  array<string, mixed>  $input  candidates[id] => votes, rejected, total
     * @return array{candidates: array<string, int>, rejected: int, total: int}
     */
    public static function normalise(array $input): array
    {
        $candidates = [];
        foreach ((array) ($input['candidates'] ?? []) as $id => $votes) {
            $candidates[(string) $id] = (int) $votes;
        }
        ksort($candidates);

        return [
            'candidates' => $candidates,
            'rejected' => (int) ($input['rejected'] ?? 0),
            'total' => (int) ($input['total'] ?? 0),
        ];
    }

    public static function same(?array $a, ?array $b): bool
    {
        return $a !== null && $b !== null && self::normalise($a) === self::normalise($b);
    }

    /**
     * Which lines differ, for the supervisor's review screen.
     *
     * @return list<string> keys like "candidate:3", "rejected", "total"
     */
    public static function differences(array $a, array $b): array
    {
        $a = self::normalise($a);
        $b = self::normalise($b);
        $diff = [];

        foreach (array_unique(array_merge(array_keys($a['candidates']), array_keys($b['candidates']))) as $id) {
            if (($a['candidates'][$id] ?? null) !== ($b['candidates'][$id] ?? null)) {
                $diff[] = 'candidate:'.$id;
            }
        }
        foreach (['rejected', 'total'] as $key) {
            if ($a[$key] !== $b[$key]) {
                $diff[] = $key;
            }
        }

        return $diff;
    }

    /**
     * The automatic checks run on every form before a person sees it.
     *
     * @return array<string, array{ok: bool|null, detail: string}>
     */
    public static function checks(PollingStation $station, array $figures, ?int $distance): array
    {
        $figures = self::normalise($figures);
        $sum = array_sum($figures['candidates']) + $figures['rejected'];
        $max = (int) config('campaign.checks.max_distance_m');

        return [
            'arithmetic' => [
                'ok' => $sum === $figures['total'],
                'detail' => $sum === $figures['total']
                    ? 'Candidate votes and rejected ballots add up to the total cast.'
                    : "Candidate votes and rejected ballots add up to {$sum}, the form says {$figures['total']}.",
            ],
            'turnout' => [
                'ok' => $figures['total'] <= $station->registered_voters,
                'detail' => $figures['total'] <= $station->registered_voters
                    ? "{$figures['total']} cast of {$station->registered_voters} registered."
                    : "{$figures['total']} cast is more than the {$station->registered_voters} registered.",
            ],
            'location' => [
                'ok' => $distance === null ? null : $distance <= $max,
                'detail' => $distance === null
                    ? 'The phone did not share a location.'
                    : "Photo taken {$distance} m from the station.",
            ],
        ];
    }

    public static function checksPass(array $checks): bool
    {
        foreach ($checks as $check) {
            if ($check['ok'] === false) {
                return false;
            }
        }

        return true;
    }
}
