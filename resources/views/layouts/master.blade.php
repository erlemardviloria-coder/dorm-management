<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Overview' }} | DormDesk</title>
    <link rel="stylesheet" href="{{ asset('dormdesk.css') }}">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <div class="shell">
        <aside class="side">
            <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark" aria-hidden="true">D</span> DormDesk</a>
            <nav class="workspace-nav" aria-label="Workspace">
                <div class="nav-group">
                    <p>Workspace</p>
                    @include('desk.nav-link', ['url' => route('dashboard'), 'label' => 'Overview', 'active' => request()->routeIs('dashboard')])
                    @include('desk.nav-link', ['url' => route('desk.index'), 'label' => 'Front desk', 'active' => request()->routeIs('desk.*') && !request()->routeIs('desk.audit')])
                    @include('desk.nav-link', ['url' => route('invoices.index'), 'label' => 'Rent bills', 'active' => request()->routeIs('invoices.*')])
                </div>
                <div class="nav-group">
                    <p>Records</p>
                    @foreach (['buildings', 'rooms', 'tenants'] as $type)
                        @include('desk.nav-link', ['url' => route('records.index', $type), 'label' => ucfirst($type), 'active' => request()->route('type') === $type])
                    @endforeach
                </div>
                <div class="nav-group">
                    <p>Reporting</p>
                    @include('desk.nav-link', ['url' => route('reports.unpaid'), 'label' => 'Unpaid rent', 'active' => request()->routeIs('reports.unpaid')])
                    @include('desk.nav-link', ['url' => route('reports.index'), 'label' => 'Reports', 'active' => request()->routeIs('reports.index')])
                    @can('manage')
                        @include('desk.nav-link', ['url' => route('desk.audit'), 'label' => 'Audit log', 'active' => request()->routeIs('desk.audit')])
                    @endcan
                </div>
            </nav>
            <form class="side-footer" method="post" action="{{ route('logout') }}">
                @csrf
                <button class="logout">Sign out</button>
            </form>
        </aside>
        <main class="main" id="main-content">
            <header class="top">
                <span>{{ now('Asia/Manila')->format('D, M j, Y') }}</span>
                <div class="profile"><span>{{ auth()->user()->email }}</span><strong>{{ auth()->user()->is_clerk ? 'Clerk' : 'Manager' }}</strong></div>
            </header>
            <div class="content">
                @if (session('status'))<p class="notice notice-success" role="status">{{ session('status') }}</p>@endif
                @if ($errors->any())
                    <ul class="notice notice-error" role="alert">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
