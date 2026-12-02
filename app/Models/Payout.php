<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One payment to one agent for one verified form. The unique form id stops a
 * second payment for the same form, and the reference is sent to Paystack so a
 * retried request is not paid twice.
 */
class Payout extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    protected $fillable = ['agent_id', 'result_form_id', 'amount', 'reference', 'transfer_code', 'status', 'attempts', 'failure_reason', 'confirmed_at'];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime'];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(ResultForm::class, 'result_form_id');
    }
}
