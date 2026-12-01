<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.company.name') }}</title>
    <meta name="description" content="@yield('description', config('app.company.tagline'))">
    <link rel="stylesheet" href="/app.css">
    <link rel="stylesheet" href="/admin.css">
    <link rel="stylesheet" href="/site.css">
</head>
<body class="site">
@php $company = config('app.company'); @endphp
<header class="site-header">
    <div class="wrap">
        <a class="logo" href="{{ route('home') }}">
            <span class="logo-mark">@include('icon', ['name' => 'building'])</span>
            <span>{{ $company['name'] }}<small>Equipment &amp; supplies</small></span>
        </a>
        <nav class="site-nav" aria-label="Main">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
            <a href="{{ route('services') }}" class="{{ request()->routeIs('services') ? 'active' : '' }}">Services</a>
            <a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.*') ? 'active' : '' }}">Rental catalogue</a>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">About us</a>
            <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Contact</a>
        </nav>
        <div class="site-actions">
            @auth
                @if (auth()->user()->isStaff())
                    <a class="btn sm dark" href="{{ route('dashboard') }}">@include('icon', ['name' => 'dashboard']) Stock manager</a>
                @endif
                <a class="btn sm" href="{{ route('rentals.mine') }}">My rentals</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn sm" type="submit">Sign out</button></form>
            @else
                <a class="btn sm" href="{{ route('login') }}">Log in</a>
                <a class="btn sm primary" href="{{ route('register') }}">Create account</a>
            @endauth
        </div>
    </div>
</header>

@if (session('success') || session('error'))
    <div class="wrap" style="padding-top:20px">
        @if (session('success'))<div class="flash ok" role="status" style="margin:0">@include('icon', ['name' => 'check']) <span>{{ session('success') }}</span></div>@endif
        @if (session('error'))<div class="flash bad" role="alert" style="margin:0">@include('icon', ['name' => 'alert']) <span>{{ session('error') }}</span></div>@endif
    </div>
@endif

@yield('content')

<footer class="site-footer">
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <a class="logo" href="{{ route('home') }}"><span class="logo-mark">@include('icon', ['name' => 'building'])</span><span>{{ $company['name'] }}</span></a>
                <p>{{ $company['tagline'] }}</p>
            </div>
            <div>
                <h4>Explore</h4>
                <a href="{{ route('services') }}">Services</a>
                <a href="{{ route('catalog.index') }}">Rental catalogue</a>
                <a href="{{ route('about') }}">About us</a>
                <a href="{{ route('contact') }}">Contact</a>
            </div>
            <div>
                <h4>Account</h4>
                @auth
                    <a href="{{ route('rentals.mine') }}">My rentals</a>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    <a href="{{ route('register') }}">Create an account</a>
                @endauth
            </div>
            <div>
                <h4>Visit or call</h4>
                <p>{{ $company['address'] }}</p>
                <p>{{ $company['phone'] }}</p>
                <p>{{ $company['email'] }}</p>
                <p>{{ $company['hours'] }}</p>
            </div>
        </div>
        <div class="foot-bottom">
            <span>© {{ date('Y') }} {{ $company['name'] }}. All rights reserved.</span>
            <a href="{{ route('login') }}" style="display:inline">Staff sign in</a>
        </div>
    </div>
</footer>
</body>
</html>
