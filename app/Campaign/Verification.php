<?php

namespace App\Campaign;

use App\Jobs\SendPayout;
use App\Models\Agent;
use App\Models\Payout;
use App\Models\ResultForm;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PhotoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The path of a result form: the agent's entry at the station, a blind second
 * entry in the verification room, a supervisor when the two disagree, and the
 * agent's payout once the form is verified.
 */
class Verification
{
    public function __construct(
        private readonly PhotoStore $photos,
        private readonly AuditLogger $audit,
    ) {}

    public function submit(Agent $agent, array $figures, ?UploadedFile $photo, ?float $lat, ?float $lng, string $source = 'station'): ResultForm
    {
        $station = $agent->station;
        if ($station === null) {
            throw ValidationException::withMessages(['photo' => 'You are not assigned to a polling station.']);
        }

        if ($station->forms()->where('status', ResultForm::STATUS_VERIFIED)->exists()) {
            throw ValidationException::withMessages(['photo' => 'This station already has a verified form. Call your supervisor if it is wrong.']);
        }

        $figures = Figures::normalise($figures);
        $distance = $lat !== null && $lng !== null ? $station->distanceTo($lat, $lng) : null;
        $path = $photo ? $this->photos->store($photo, 'forms') : null;

        return DB::transaction(function () use ($agent, $station, $figures, $path, $lat, $lng, $distance, $source) {
            // A new photo replaces any earlier entry that was not yet verified.
            $station->forms()->whereIn('status', [ResultForm::STATUS_PENDING, ResultForm::STATUS_FLAGGED])
                ->update(['status' => 'replaced']);

            return ResultForm::create([
                'polling_station_id' => $station->id,
                'agent_id' => $agent->id,
                'photo_path' => $path,
                'source' => $source,
                'photo_latitude' => $lat,
                'photo_longitude' => $lng,
                'photo_distance_m' => $distance,
                'photo_taken_at' => now(),
                'agent_figures' => $figures,
                'checks' => Figures::checks($station, $figures, $distance),
                'status' => ResultForm::STATUS_PENDING,
            ]);
        });
    }

    /**
     * The oldest form waiting for a second entry. A verifier never gets a form
     * they already worked on.
     */
    public function next(User $verifier): ?ResultForm
    {
        return ResultForm::query()
            ->whereHas('station', fn ($q) => $q->where('campaign_id', $verifier->campaign_id))
            ->where('status', ResultForm::STATUS_PENDING)
            ->whereNull('verifier_figures')
            ->oldest()
            ->first();
    }

    public function enter(ResultForm $form, User $verifier, array $figures): ResultForm
    {
        return DB::transaction(function () use ($form, $verifier, $figures) {
            $form = ResultForm::lockForUpdate()->findOrFail($form->id);
            if ($form->status !== ResultForm::STATUS_PENDING || $form->verifier_figures !== null) {
                throw ValidationException::withMessages(['total' => 'Someone else has already entered this form. Open the next one.']);
            }

            $figures = Figures::normalise($figures);
            $match = Figures::same($form->agent_figures, $figures);
            $checksPass = Figures::checksPass($form->checks);

            $form->forceFill([
                'verifier_figures' => $figures,
                'verifier_id' => $verifier->id,
                'status' => $match && $checksPass ? ResultForm::STATUS_VERIFIED : ResultForm::STATUS_FLAGGED,
                'flag_reason' => match (true) {
                    ! $match => 'The two entries do not match.',
                    ! $checksPass => 'An automatic check failed.',
                    default => null,
                },
                'verified_at' => $match && $checksPass ? now() : null,
            ])->save();

            $this->audit->record('form.entered', $form, null, ['status' => $form->status], $verifier);

            if ($form->status === ResultForm::STATUS_VERIFIED) {
                $this->releasePayout($form);
            }

            return $form;
        });
    }

    /**
     * A supervisor reads the photo and settles the figures. The original two
     * entries are left in place for the evidence pack.
     */
    public function resolve(ResultForm $form, User $supervisor, array $figures, string $note): ResultForm
    {
        return DB::transaction(function () use ($form, $supervisor, $figures, $note) {
            $form = ResultForm::lockForUpdate()->findOrFail($form->id);
            if ($form->status !== ResultForm::STATUS_FLAGGED) {
                throw ValidationException::withMessages(['note' => 'This form is no longer waiting for review.']);
            }

            $before = ['status' => $form->status, 'verifier_figures' => $form->verifier_figures];
            $form->forceFill([
                'verifier_figures' => Figures::normalise($figures),
                'status' => ResultForm::STATUS_VERIFIED,
                'flag_reason' => trim($form->flag_reason.' Settled by supervisor: '.$note),
                'resolved_by' => $supervisor->id,
                'verified_at' => now(),
            ])->save();

            $this->audit->record('form.resolved', $form, $before, ['status' => $form->status, 'verifier_figures' => $form->verifier_figures], $supervisor);
            $this->releasePayout($form);

            return $form;
        });
    }

    private function releasePayout(ResultForm $form): void
    {
        $payout = Payout::firstOrCreate(['result_form_id' => $form->id], [
            'agent_id' => $form->agent_id,
            'amount' => (int) config('campaign.payouts.amount'),
            'reference' => 'agent-'.$form->agent_id.'-form-'.$form->id.'-'.Str::lower(Str::random(6)),
            'status' => Payout::STATUS_QUEUED,
        ]);

        if ($payout->wasRecentlyCreated) {
            SendPayout::dispatch($payout->id)->afterCommit();
        }
    }
}
