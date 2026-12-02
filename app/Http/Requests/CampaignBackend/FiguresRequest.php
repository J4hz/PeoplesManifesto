<?php

namespace App\Http\Requests\CampaignBackend;

use App\Campaign\Figures;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Result figures: one box per candidate, rejected ballots and total cast.
 */
abstract class FiguresRequest extends FormRequest
{
    abstract protected function candidateIds(): array;

    public function rules(): array
    {
        $rules = [
            'candidates' => ['required', 'array'],
            'rejected' => ['required', 'integer', 'min:0', 'max:5000'],
            'total' => ['required', 'integer', 'min:0', 'max:5000'],
        ];

        foreach ($this->candidateIds() as $id) {
            $rules['candidates.'.$id] = ['required', 'integer', 'min:0', 'max:5000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['candidates.*.required' => 'Enter the votes for every candidate, 0 if none.'];
    }

    /**
     * @return array{candidates: array<string, int>, rejected: int, total: int}
     */
    public function figures(): array
    {
        $candidates = [];
        foreach ($this->candidateIds() as $id) {
            $candidates[(string) $id] = (int) $this->input('candidates.'.$id);
        }

        return Figures::normalise(['candidates' => $candidates, 'rejected' => $this->integer('rejected'), 'total' => $this->integer('total')]);
    }
}
