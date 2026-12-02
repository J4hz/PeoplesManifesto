<?php

namespace App\Http\Requests\CampaignBackend;

class EnterFiguresRequest extends FiguresRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('verify-forms') ?? false;
    }

    protected function candidateIds(): array
    {
        return $this->user()->campaign->candidates->pluck('id')->all();
    }
}
