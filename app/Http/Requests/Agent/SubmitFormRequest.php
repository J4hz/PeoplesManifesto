<?php

namespace App\Http\Requests\Agent;

use App\Http\Requests\CampaignBackend\FiguresRequest;

class SubmitFormRequest extends FiguresRequest
{
    use Positioned;

    public function authorize(): bool
    {
        return $this->user('agent')?->station !== null;
    }

    public function rules(): array
    {
        return parent::rules() + $this->positionRules() + [
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('civic.photos.max_kilobytes')],
        ];
    }

    protected function candidateIds(): array
    {
        return $this->user('agent')->campaign->candidates->pluck('id')->all();
    }
}
