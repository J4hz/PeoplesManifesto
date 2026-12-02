<?php

namespace App\Http\Requests\Agent;

use App\Http\Requests\CampaignBackend\FiguresRequest;

class ReadoutRequest extends FiguresRequest
{
    public function authorize(): bool
    {
        return $this->user('agent')?->isTally() ?? false;
    }

    public function rules(): array
    {
        return parent::rules() + [
            'station_id' => ['required', 'integer'],
            'objection_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function candidateIds(): array
    {
        return $this->user('agent')->campaign->candidates->pluck('id')->all();
    }
}
