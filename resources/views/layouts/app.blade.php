<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Ticket Classifier') | Abdallah Elhasany</title>
    @vite('resources/css/app.css')
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="wordmark" href="{{ route('dashboard') }}">Abdallah Elhasany<span class="product">Ticket Classifier</span></a>
            @auth
                <nav class="nav" aria-label="Main">
                    <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Overview</a>
                    <a href="{{ route('tickets.index') }}" @class(['active' => request()->routeIs('tickets.index', 'tickets.show')])>Tickets</a>
                    <a href="{{ route('tickets.create') }}" @class(['active' => request()->routeIs('tickets.create')])>New ticket</a>
                    <a href="{{ route('bulk.create') }}" @class(['active' => request()->routeIs('bulk.*')])>Bulk</a>
                    <a href="{{ route('learning') }}" @class(['active' => request()->routeIs('learning')])>Learning</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('rules.index') }}" @class(['active' => request()->routeIs('rules.*')])>Rules</a>
                    @endif
                </nav>
                <div class="who">
                    <span>{{ auth()->user()->name }} <span class="badge badge-mist">{{ auth()->user()->role }}</span></span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-quiet" type="submit">Sign out</button></form>
                </div>
            @endauth
        </div>
    </header>

    <main class="page">
        @if (session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="footer">
        <div class="footer-inner">
            <span>Abdallah Elhasany | عبدالله الحسني</span>
            <span>Classifier: {{ config('classifier.driver') }}</span>
        </div>
    </footer>
<script>
document.querySelectorAll('table').forEach(function (t) {
    var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (h) { return h.textContent.trim(); });
    t.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
            if (td.tagName === 'TD' && heads[i] && td.colSpan < 2) { td.setAttribute('data-label', heads[i]); }
        });
    });
});
</script>
</body>
</html>
