@extends('morched::layouts.public', ['title' => 'Payment', 'robots' => 'noindex,nofollow'])

@section('content')
<div class="m-card">
    @if ($payment && $payment->status === 'paid')
        <span class="m-pill">✓ Paid</span>
        <h1>Thank you! {{ $tenant->shop_name }} is live.</h1>
        <p class="m-lead">
            {{ $payment->days }} days added. Active until <strong>{{ $tenant->license_expires_at->format('d/m/Y') }}</strong>.
        </p>
        <p><a class="m-btn" href="{{ $tenant->url() }}/?morched_refresh=1">Open the shop →</a></p>
    @elseif ($payment && $payment->status === 'pending')
        <span class="m-pill">Checking...</span>
        <h1>We are confirming your payment.</h1>
        <p class="m-lead">This can take a few seconds. This page refreshes by itself.</p>
        <script>setTimeout(function () { location.reload(); }, 5000);</script>
    @else
        <span class="m-pill" style="background:#fdecea">Not paid</span>
        <h1>The payment did not go through.</h1>
        <p class="m-lead">No money was taken. You can try again.</p>
        @if ($tenant)
            <p><a class="m-btn" href="{{ $tenant->payUrl() }}">Try again</a></p>
        @endif
    @endif
</div>
@endsection
