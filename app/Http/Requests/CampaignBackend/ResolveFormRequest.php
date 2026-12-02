<?php

namespace App\Http\Requests\CampaignBackend;

class ResolveFormRequest extends FiguresRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('campaign') ?? false;
    }

    public function rules(): array
    {
        return parent::rules() + ['note' => ['required', 'string', 'min:5', 'max:300']];
    }

    protected function candidateIds(): array
    {
        return $this->user()->campaign->candidates->pluck('id')->all();
    }
}
