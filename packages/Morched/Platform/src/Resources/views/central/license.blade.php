@extends('morched::layouts.public', ['title' => 'License for '.$tenant->shop_name, 'robots' => 'noindex,nofollow'])

@section('content')
<div class="m-card">
    <span class="m-pill">License</span>
    <h1>{{ $tenant->shop_name }}</h1>
    <p class="m-lead">
        {{ $tenant->subdomain }}.{{ config('morched.base_domain') }} &middot;
        @switch ($state)
            @case('active') Active until {{ $tenant->license_expires_at->format('d/m/Y') }} ({{ $tenant->daysLeft() }} days left) @break
            @case('expired') Paused since {{ $tenant->license_expires_at->format('d/m/Y') }} @break
            @case('suspended') Suspended @break
            @default Not activated yet
        @endswitch
    </p>

    @if ($state === 'suspended')
        <div class="m-errors">This shop is suspended. Contact {{ config('morched.brand.support_email') }}.</div>
    @else
        @if ($errors->any())
            <div class="m-errors"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ route('morched.license.pay', $tenant->subdomain) }}" id="pay-form">
            @csrf
            <label for="days">How many days?</label>
            <input type="number" id="days" name="days" min="{{ $minDays }}" max="{{ $maxDays }}" step="1" value="{{ old('days', $defaultDays) }}" required inputmode="numeric">

            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
                @foreach ([7, 30, 90, 180, 365] as $preset)
                    <button type="button" class="m-pill" style="cursor:pointer;background:#fff" data-days="{{ $preset }}">{{ $preset === 365 ? '1 year' : $preset.' days' }}</button>
                @endforeach
            </div>

            <p style="margin:22px 0 4px;color:var(--m-muted)">Total</p>
            <div class="m-price" id="price">-</div>
            <p class="m-hint" id="until"></p>

            <p style="margin-top:20px">
                <button class="m-btn" type="submit" id="pay-btn">Pay with Flouci</button>
            </p>
            <p class="m-hint" style="text-align:center">1 year = {{ number_format($yearPrice / 1000, 3, '.', ' ') }} DT. Days are added to your current end date. Secure payment by Flouci (card or wallet).</p>
        </form>
    @endif
</div>

<script>
(function () {
    var year = {{ (int) $yearPrice }}, min = {{ $minDays }}, max = {{ $maxDays }};
    var current = {{ $tenant->license_expires_at && $tenant->license_expires_at->isFuture() ? $tenant->license_expires_at->getTimestamp() * 1000 : 'null' }};
    var input = document.getElementById('days');
    if (!input) return;

    function update() {
        var d = parseInt(input.value, 10);
        var ok = d >= min && d <= max;
        document.getElementById('pay-btn').disabled = !ok;
        if (!ok) { document.getElementById('price').textContent = '-'; document.getElementById('until').textContent = 'Between ' + min + ' and ' + max + ' days.'; return; }
        // Display only: the server computes the real price.
        var millimes = Math.floor((2 * d * year + 365) / 730);
        document.getElementById('price').textContent = (millimes / 1000).toFixed(3) + ' DT';
        var start = current && current > Date.now() ? new Date(current) : new Date();
        start.setDate(start.getDate() + d);
        document.getElementById('until').textContent = 'Active until ' + start.toLocaleDateString('fr-TN');
    }

    document.querySelectorAll('[data-days]').forEach(function (b) {
        b.addEventListener('click', function () { input.value = b.getAttribute('data-days'); update(); });
    });
    input.addEventListener('input', update);
    document.getElementById('pay-form').addEventListener('submit', function () {
        var b = document.getElementById('pay-btn'); b.disabled = true; b.textContent = 'Opening Flouci...';
    });
    update();
})();
</script>
@endsection
