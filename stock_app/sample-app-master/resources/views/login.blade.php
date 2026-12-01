@extends('site-layout')
@section('title', 'Log in')

@section('content')
<section class="auth-wrap">
    <div class="auth-card">
        <h1>Welcome back</h1>
        <p class="sub">Log in to manage your rentals. Staff are taken to the stock manager.</p>

        <form method="POST" action="{{ route('login') }}" class="stack" novalidate>
            @csrf
            <input type="hidden" name="next" value="{{ $next }}">
            <div>
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
                @error('password') <div class="err">{{ $message }}</div> @enderror
            </div>
            <label class="check" style="padding:0"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button class="btn primary block lg" type="submit">Log in</button>
        </form>

        <p class="center muted" style="margin:22px 0 0">New here? <a href="{{ route('register', array_filter(['next' => $next])) }}">Create an account</a></p>

        @if (config('app.debug'))
            <div class="demo"><strong>Demo accounts</strong> (visible only in debug mode)<br>
                Staff: <span class="mono">staff@sitestock.test</span><br>
                Customer: <span class="mono">customer@sitestock.test</span><br>
                Password: <span class="mono">ChangeMe123!</span> (unless SEED_PASSWORD was set)</div>
        @endif
    </div>
</section>
@endsection
