@extends('site-layout')
@section('title', 'Create an account')

@section('content')
<section class="auth-wrap">
    <div class="auth-card" style="max-width:520px">
        <h1>Create your account</h1>
        <p class="sub">Free, and it takes a minute. You can then request equipment and follow your rentals.</p>

        <form method="POST" action="{{ route('register') }}" class="stack" novalidate>
            @csrf
            <input type="hidden" name="next" value="{{ $next }}">
            <div>
                <label for="name">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                @error('name') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                @error('email') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="form-grid" style="gap:16px">
                <div>
                    <label for="phone">Phone <span class="muted">(optional)</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                    @error('phone') <div class="err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="company">Company <span class="muted">(optional)</span></label>
                    <input id="company" type="text" name="company" value="{{ old('company') }}" autocomplete="organization">
                    @error('company') <div class="err">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="form-grid" style="gap:16px">
                <div>
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
                    <div class="hint">At least 8 characters.</div>
                    @error('password') <div class="err">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
            </div>
            <button class="btn primary block lg" type="submit">Create account</button>
        </form>

        <p class="center muted" style="margin:22px 0 0">Already registered? <a href="{{ route('login', array_filter(['next' => $next])) }}">Log in</a></p>
    </div>
</section>
@endsection
