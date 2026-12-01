<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Stock') · {{ config('app.company.name') }} Stock</title>
    <link rel="stylesheet" href="/app.css">
    <link rel="stylesheet" href="/admin.css">
</head>
<body>
@php
    $pending = \App\Models\Rental::where('status', 'pending')->count();
    $overdue = \App\Models\Rental::where('status', 'active')->whereDate('end_date', '<', today())->count();
@endphp
<div class="shell">
    <aside class="sidebar">
        <a class="logo" href="{{ route('dashboard') }}">
            <span class="logo-mark">@include('icon', ['name' => 'building'])</span>
            <span>{{ config('app.company.name') }}<small>Stock manager</small></span>
        </a>

        <div class="side-label">Manage</div>
        <nav class="side-nav">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">@include('icon', ['name' => 'dashboard']) Dashboard</a>
            <a href="{{ route('equipment.index') }}" class="{{ request()->routeIs('equipment.*') ? 'active' : '' }}">@include('icon', ['name' => 'box']) Equipment</a>
            <a href="{{ route('movements.index') }}" class="{{ request()->routeIs('movements.*') ? 'active' : '' }}">@include('icon', ['name' => 'swap']) Movements</a>
            <a href="{{ route('stock.rentals.index') }}" class="{{ request()->routeIs('stock.rentals.*') ? 'active' : '' }}">
                @include('icon', ['name' => 'key']) Rentals
                @if ($overdue) <span class="pill red" title="Overdue returns">{{ $overdue }}</span>
                @elseif ($pending) <span class="pill" title="Awaiting approval">{{ $pending }}</span> @endif
            </a>
            <a href="{{ route('team.index') }}" class="{{ request()->routeIs('team.*') ? 'active' : '' }}">@include('icon', ['name' => 'user']) Team</a>
        </nav>

        <div class="side-label">Website</div>
        <nav class="side-nav">
            <a href="{{ route('home') }}" target="_blank" rel="noopener">@include('icon', ['name' => 'globe']) View website</a>
            <a href="{{ route('catalog.index') }}" target="_blank" rel="noopener">@include('icon', ['name' => 'layers']) Rental catalogue</a>
        </nav>

        <div class="side-foot">
            <div class="user-card">
                <div class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="who"><strong>{{ auth()->user()->name }}</strong><span>Staff</span></div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="link-btn" type="submit">@include('icon', ['name' => 'logout']) Sign out</button>
            </form>
        </div>
    </aside>

    <main class="content">
        @if (session('success'))
            <div class="flash ok" role="status">@include('icon', ['name' => 'check']) <span>{{ session('success') }}</span></div>
        @endif
        @if (session('error'))
            <div class="flash bad" role="alert">@include('icon', ['name' => 'alert']) <span>{{ session('error') }}</span></div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>
