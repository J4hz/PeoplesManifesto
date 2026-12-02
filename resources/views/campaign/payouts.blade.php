<x-layout.staff title="Agent payments" active="c-payouts">
    <div class="page-head">
        <h1>Agent payments</h1>
        <p>Each agent is paid by M-Pesa through Paystack once their station's form is verified. A payment is only marked paid when Paystack confirms it.</p>
    </div>
    @unless ($live)
        <div class="notice notice-warn">Paystack test mode: no key is set, so no money moves. "Confirm" plays the part of Paystack's webhook.</div>
    @endunless
    <div class="stats">
        @foreach (['paid' => 'Paid', 'sent' => 'Waiting for M-Pesa', 'failed' => 'Failed', 'queued' => 'Queued'] as $status => $label)
            <x-stat-tile :value="'KES '.number_format($totals[$status]['amount'] ?? 0)" :label="($totals[$status]['count'] ?? 0).' '.$label" />
        @endforeach
    </div>
    <div class="card card-flush table-wrap">
        <table>
            <thead><tr><th scope="col">Agent</th><th scope="col">Station</th><th scope="col" class="num">Amount</th><th scope="col">Status</th><th scope="col">Reference</th><th scope="col"></th></tr></thead>
            <tbody>
                @foreach ($payouts as $payout)
                    <tr>
                        <th scope="row">{{ $payout->agent->name }}<br><span class="small muted">{{ $payout->agent->maskedPhone() }}</span></th>
                        <td>{{ $payout->agent->station?->label() }}</td>
                        <td class="num">{{ number_format($payout->amount) }}</td>
                        <td><x-campaign-status :status="$payout->status" />@if ($payout->failure_reason)<br><span class="small">{{ $payout->failure_reason }}</span>@endif</td>
                        <td class="small muted">{{ $payout->reference }}</td>
                        <td class="nowrap">
                            @if ($payout->status === 'failed')
                                <form method="POST" action="{{ route('campaign.payouts.retry', $payout) }}" class="inline-form">@csrf<button class="btn btn-quiet btn-small">Retry</button></form>
                            @endif
                            @if (! $live && config('civic.demo.enabled') && in_array($payout->status, ['sent', 'queued'], true))
                                <form method="POST" action="{{ route('campaign.payouts.confirm', $payout) }}" class="inline-form">@csrf<button class="btn btn-quiet btn-small">Confirm</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layout.staff>
