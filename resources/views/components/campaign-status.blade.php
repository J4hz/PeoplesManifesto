@props(['status'])
@php
    $labels = [
        'pending' => 'Waiting for second entry',
        'flagged' => 'Needs supervisor',
        'verified' => 'Verified',
        'queued' => 'Queued',
        'sent' => 'Sent, waiting for M-Pesa',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'match' => 'Matches our form',
        'mismatch' => 'Does not match',
        'no_form' => 'No verified form yet',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'pill pill-'.$status]) }}>{{ $labels[$status] ?? ucfirst($status) }}</span>
