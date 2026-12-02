<?php

namespace App\Jobs;

use App\Models\Payout;
use App\Payments\PaystackClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendPayout implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $payoutId)
    {
        $this->onQueue('payouts');
    }

    public function handle(PaystackClient $paystack): void
    {
        $payout = Payout::with('agent')->find($this->payoutId);

        // Only queued and failed payouts are sent, so a duplicate job cannot pay twice.
        if ($payout === null || ! in_array($payout->status, [Payout::STATUS_QUEUED, Payout::STATUS_FAILED], true)) {
            return;
        }

        $agent = $payout->agent;
        $payout->increment('attempts');

        try {
            if ($agent->paystack_recipient === null) {
                $agent->forceFill(['paystack_recipient' => $paystack->createRecipient($agent->name, (string) $agent->phone)])->save();
            }

            $result = $paystack->transfer($agent->paystack_recipient, $payout->amount, $payout->reference, 'Polling agent, form verified');
            $payout->forceFill([
                'transfer_code' => $result['transfer_code'],
                'status' => $result['status'] === 'success' ? Payout::STATUS_PAID : Payout::STATUS_SENT,
                'confirmed_at' => $result['status'] === 'success' ? now() : null,
                'failure_reason' => null,
            ])->save();
        } catch (Throwable $e) {
            $payout->forceFill(['status' => Payout::STATUS_FAILED, 'failure_reason' => mb_substr($e->getMessage(), 0, 250)])->save();
            report($e);
        }
    }
}
