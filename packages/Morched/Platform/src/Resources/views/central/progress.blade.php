@extends('morched::layouts.public', ['title' => 'Creating '.$tenant->shop_name, 'robots' => 'noindex,nofollow'])

@section('content')
<div class="m-card">
    <span class="m-pill">⚡ Clone Me</span>
    <h1 id="title">Building {{ $tenant->shop_name }}...</h1>
    <p class="m-lead">This takes 1 to 3 minutes. Keep this page open.</p>

    <ul class="m-steps" id="steps">
        <li data-step="database">Creating your database</li>
        <li data-step="assistant">Preparing your AI assistant</li>
        <li data-step="server">Setting up your server</li>
        <li data-step="starting">Starting your shop</li>
        <li data-step="done">Ready!</li>
    </ul>

    <div id="error" class="m-errors hidden"></div>

    @if ($password)
        <div style="margin:18px 0">
            <label>Your admin login</label>
            <div>Email: <strong>{{ $tenant->email }}</strong></div>
            <div style="margin-top:6px">Password: <span class="m-secret">{{ $password }}</span></div>
            <p class="m-hint">Write it down now. It is shown only here and never emailed. You can change it in your admin.</p>
        </div>
    @endif

    <div id="ready" class="hidden">
        <p><a class="m-btn" id="admin-link" href="{{ $tenant->adminUrl() }}">Open my admin →</a></p>
        <p><a class="m-btn dark" href="{{ route('morched.clone.manual', ['subdomain' => $tenant->subdomain, 'token' => $token]) }}">Download my manual (PDF + QR code)</a></p>
        <p class="m-hint">Your shop: <a href="{{ $tenant->url() }}">{{ $tenant->url() }}</a>. The first page load can take up to a minute while it finishes starting.</p>
    </div>
</div>

<script>
(function () {
    var order = ['database', 'assistant', 'server', 'starting', 'done'];
    var url = '{{ route('morched.clone.progress.json', ['subdomain' => $tenant->subdomain, 'token' => $token]) }}';

    function render(d) {
        var idx = order.indexOf(d.step || 'database');
        document.querySelectorAll('#steps li').forEach(function (li, i) {
            li.className = i < idx || d.status === 'ready' ? 'done' : (i === idx ? 'now' : '');
        });
        var err = document.getElementById('error');
        if (d.error) { err.textContent = d.error; err.classList.remove('hidden'); } else { err.classList.add('hidden'); }
        if (d.status === 'ready') {
            document.getElementById('title').textContent = 'Your shop is ready 🎉';
            document.getElementById('ready').classList.remove('hidden');
            return true;
        }
        return false;
    }

    function poll() {
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (!render(d)) setTimeout(poll, 4000); })
            .catch(function () { setTimeout(poll, 6000); });
    }
    poll();
})();
</script>
@endsection
