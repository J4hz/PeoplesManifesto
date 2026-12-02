<?php

namespace App\Payments;

interface PaystackClient
{
    /**
     * Registers an M-Pesa number as a transfer recipient and returns its recipient code.
     */
    public function createRecipient(string $name, string $phone): string;

    /**
     * Starts a transfer from the Paystack balance. Amount is in shillings.
     *
     * @return array{transfer_code: string, status: string}
     */
    public function transfer(string $recipient, int $amount, string $reference, string $reason): array;

    /**
     * Sends an M-Pesa payment prompt to the donor's phone. The result arrives by webhook.
     */
    public function chargeMpesa(string $phone, int $amount, string $reference): void;
}
