<?php

namespace App\Payments;

use App\Jobs\SendPayout;
use App\Models\Donation;
use App\Models\Payout;
use App\Services\AuditLogger;

/**
 * A payout is only marked paid when Paystack says so. The response to the
 * transfer request is not proof, since M-Pesa can still reject it.
 */
class PaystackEvents
{
    public function __construct(private readonly AuditLogger $audit) {}

    public static function signatureIsValid(string $body, ?string $signature, ?string $secret): bool
    {
        if ($signature === null || $secret === null || $secret === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $body, $secret), $signature);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function handle(array $event): void
    {
        if (($event['event'] ?? null) === 'charge.success') {
            Donation::where('reference', data_get($event, 'data.reference'))->where('status', 'pending')->update(['status' => 'paid']);

            return;
        }

        $reference = data_get($event, 'data.reference');
        $payout = is_string($reference) ? Payout::where('reference', $reference)->first() : null;

        if ($payout === null || $payout->status === Payout::STATUS_PAID) {
            return;
        }

        match ($event['event'] ?? null) {
            'transfer.success' => $this->paid($payout),
            'transfer.failed', 'transfer.reversed' => $this->failed($payout, (string) data_get($event, 'data.reason', $event['event'])),
            default => null,
        };
    }

    private function paid(Payout $payout): void
    {
        $payout->forceFill(['status' => Payout::STATUS_PAID, 'confirmed_at' => now(), 'failure_reason' => null])->save();
        $this->audit->record('payout.paid', $payout, null, ['reference' => $payout->reference]);
    }

    private function failed(Payout $payout, string $reason): void
    {
        $payout->forceFill(['status' => Payout::STATUS_FAILED, 'failure_reason' => mb_substr($reason, 0, 250)])->save();
        $this->audit->record('payout.failed', $payout, null, ['reason' => $payout->failure_reason]);

        if ($payout->attempts < (int) config('campaign.payouts.max_attempts')) {
            SendPayout::dispatch($payout->id)->delay(now()->addMinutes(5));
        }
    }
}
