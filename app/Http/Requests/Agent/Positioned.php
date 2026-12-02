<?php

namespace App\Http\Requests\Agent;

use App\Models\PollingStation;

/**
 * Latitude and longitude from the phone, when it shared them. In demo mode the
 * agent can choose to stand at the station, since the browser is elsewhere.
 */
trait Positioned
{
    protected function positionRules(): array
    {
        return [
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'demo_at_station' => ['boolean'],
        ];
    }

    /**
     * @return array{0: ?float, 1: ?float}
     */
    public function position(?PollingStation $station): array
    {
        if ($station && config('civic.demo.enabled') && $this->boolean('demo_at_station')) {
            return [$station->latitude + 0.0002, $station->longitude + 0.0001];
        }

        if ($this->filled('latitude') && $this->filled('longitude')) {
            return [(float) $this->input('latitude'), (float) $this->input('longitude')];
        }

        return [null, null];
    }
}
