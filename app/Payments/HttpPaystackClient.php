<?php

namespace App\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpPaystackClient implements PaystackClient
{
    public function __construct(private readonly string $secret) {}

    public function createRecipient(string $name, string $phone): string
    {
        $response = $this->http()->post('/transferrecipient', [
            'type' => 'mobile_money',
            'name' => $name,
            // Paystack expects the local format for M-Pesa numbers.
            'account_number' => '0'.substr($phone, -9),
            'bank_code' => config('services.paystack.mpesa_bank_code'),
            'currency' => config('services.paystack.currency'),
        ]);

        $code = $response->json('data.recipient_code');
        if (! $response->successful() || ! is_string($code)) {
            throw new RuntimeException('Paystack did not create the recipient: '.$response->json('message', 'no message'));
        }

        return $code;
    }

    public function transfer(string $recipient, int $amount, string $reference, string $reason): array
    {
        $response = $this->http()->post('/transfer', [
            'source' => 'balance',
            // Paystack amounts are in the subunit, cents for KES.
            'amount' => $amount * 100,
            'recipient' => $recipient,
            'reference' => $reference,
            'reason' => $reason,
            'currency' => config('services.paystack.currency'),
        ]);

        $code = $response->json('data.transfer_code');
        if (! $response->successful() || ! is_string($code)) {
            throw new RuntimeException('Paystack refused the transfer: '.$response->json('message', 'no message'));
        }

        return ['transfer_code' => $code, 'status' => (string) $response->json('data.status', 'pending')];
    }

    public function chargeMpesa(string $phone, int $amount, string $reference): void
    {
        $response = $this->http()->post('/charge', [
            // Paystack needs an email on every charge. Donors are not asked for one.
            'email' => 'donor-'.substr(hash('sha256', $reference), 0, 12).'@donations.invalid',
            'amount' => $amount * 100,
            'currency' => config('services.paystack.currency'),
            'reference' => $reference,
            'mobile_money' => ['phone' => '+'.ltrim($phone, '+'), 'provider' => 'mpesa'],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Paystack refused the charge: '.$response->json('message', 'no message'));
        }
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl((string) config('services.paystack.base_url'))
            ->withToken($this->secret)
            ->acceptJson()
            ->timeout(20);
    }
}
