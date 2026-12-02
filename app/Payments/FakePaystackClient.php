<?php

namespace App\Payments;

use RuntimeException;

/**
 * Used when no Paystack key is set. No money moves. Transfers stay "pending"
 * until a confirmation arrives, which in demo mode is a button on the payouts page.
 */
class FakePaystackClient implements PaystackClient
{
    public function createRecipient(string $name, string $phone): string
    {
        if (app()->isProduction()) {
            throw new RuntimeException('PAYSTACK_SECRET_KEY is not set. Agent payouts cannot run in production without it.');
        }

        return 'RCP_demo_'.substr(hash('sha256', $phone), 0, 10);
    }

    public function transfer(string $recipient, int $amount, string $reference, string $reason): array
    {
        return ['transfer_code' => 'TRF_demo_'.substr(hash('sha256', $reference), 0, 10), 'status' => 'pending'];
    }

    public function chargeMpesa(string $phone, int $amount, string $reference): void
    {
        // Nothing to send. The donation stays pending, as it would until Paystack confirms.
    }
}
