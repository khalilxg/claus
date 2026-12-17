@extends('morched::layouts.public', ['title' => 'Clone Me: open your own shop'])

@section('content')
<div class="m-card">
    <span class="m-pill">⚡ Clone Me</span>
    <h1>Your own online shop in 2 minutes.</h1>
    <p class="m-lead">Fill this in and we build a copy of this shop for you, with your name, your link and an AI assistant that helps you set it up.</p>

    @if ($errors->any())
        <div class="m-errors">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('morched.clone.store') }}" enctype="multipart/form-data" id="clone-form">
        @csrf

        {{-- Honeypot: leave empty --}}
        <div style="position:absolute;left:-9999px" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>

        <h2>1. Your shop</h2>
        <label for="shop_name">Shop name</label>
        <input type="text" id="shop_name" name="shop_name" value="{{ old('shop_name') }}" required maxlength="80" placeholder="Ex: Yasmine Style">

        <label for="subdomain">Shop link</label>
        <div class="m-sub">
            <input type="text" id="subdomain" name="subdomain" value="{{ old('subdomain') }}" required maxlength="30" pattern="[a-z0-9][a-z0-9-]{1,28}[a-z0-9]" placeholder="yasmine-style" autocapitalize="off" autocomplete="off">
            <span>.{{ $baseDomain }}</span>
        </div>
        <div class="m-hint" id="sub-status">Lowercase letters, numbers and dashes.</div>

        <h2>2. You</h2>
        <label for="owner_name">Full name (as on your CIN)</label>
        <input type="text" id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required maxlength="120">

        <div class="m-row">
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="190">
            </div>
            <div>
                <label for="phone">Phone</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required placeholder="20 123 456">
            </div>
        </div>

        <div class="m-row">
            <div>
                <label for="cin_number">CIN number</label>
                <input type="text" id="cin_number" name="cin_number" value="{{ old('cin_number') }}" required inputmode="numeric" pattern="\d{8}" maxlength="8">
            </div>
            <div>
                <label for="date_of_birth">Date of birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}" required max="{{ now()->subYears(18)->toDateString() }}">
                <div class="m-hint">You must be 18 or older.</div>
            </div>
        </div>

        <label for="cin_image">Photo or scan of your CIN (front)</label>
        <input type="file" id="cin_image" name="cin_image" required accept="image/jpeg,image/png,application/pdf">
        <div class="m-hint">JPG, PNG or PDF, max 5 MB. Stored encrypted, only used to verify your identity.</div>

        <h2>3. Agreement</h2>
        <label class="m-check">
            <input type="checkbox" name="terms" value="1" @checked(old('terms')) required>
            <span>I accept the <a href="{{ route('morched.terms') }}" target="_blank">terms of use</a> (version {{ $termsVersion }}).</span>
        </label>
        <label class="m-check">
            <input type="checkbox" name="responsibility" value="1" @checked(old('responsibility')) required>
            <span>I am fully responsible for the products I sell and the content of my shop. I will not sell counterfeit or illegal products. I understand that a shop that breaks the rules is suspended automatically.</span>
        </label>

        <p style="margin-top:22px">
            <button class="m-btn" type="submit" id="submit-btn">Create my shop ⚡</button>
        </p>
        <p class="m-hint" style="text-align:center">Free to build. You only pay a license when you want customers to see your shop.</p>
    </form>
</div>

<script>
(function () {
    var input = document.getElementById('subdomain');
    var status = document.getElementById('sub-status');
    var shop = document.getElementById('shop_name');
    var timer, touched = !!input.value;

    function slugify(v) {
        return v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 30);
    }

    function check() {
        var v = input.value.trim().toLowerCase();
        if (v.length < 3) { status.textContent = 'At least 3 characters.'; status.className = 'm-hint'; return; }
        fetch('{{ url('clone/check') }}/' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                status.textContent = d.available ? '✓ ' + v + '.{{ $baseDomain }} is available' : d.message;
                status.className = d.available ? 'm-hint m-ok' : 'm-field-error';
            }).catch(function () {});
    }

    shop.addEventListener('input', function () {
        if (!touched) { input.value = slugify(shop.value); clearTimeout(timer); timer = setTimeout(check, 400); }
    });
    input.addEventListener('input', function () {
        touched = true; input.value = input.value.toLowerCase(); clearTimeout(timer); timer = setTimeout(check, 400);
    });

    document.getElementById('clone-form').addEventListener('submit', function () {
        var b = document.getElementById('submit-btn'); b.disabled = true; b.textContent = 'Creating...';
    });
})();
</script>
@endsection
