@extends('layout')
@php $editing = $member->exists; $self = $editing && $member->id === auth()->id(); @endphp
@section('title', $editing ? 'Edit account' : 'New staff account')

@section('content')
    <div class="page-head">
        <div>
            <a class="crumb" href="{{ route('team.index') }}">@include('icon', ['name' => 'arrow-left']) Team</a>
            <h1>{{ $editing ? $member->name : 'New staff account' }}</h1>
            <p class="sub">{{ $editing ? 'Update details, change the role or set a new password.' : 'Staff get full access to stock, rentals and team management.' }}</p>
        </div>
    </div>

    <form method="POST" class="card stack" style="max-width:760px" novalidate
          action="{{ $editing ? route('team.update', $member) : route('team.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="form-grid">
            <div>
                <label for="name">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $member->name) }}" required maxlength="255" autocomplete="off">
                @error('name') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="email">Email (used to log in)</label>
                <input id="email" type="email" name="email" value="{{ old('email', $member->email) }}" required maxlength="255" autocomplete="off">
                @error('email') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div>
                <label for="phone">Phone</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone', $member->phone) }}" maxlength="40">
                @error('phone') <div class="err">{{ $message }}</div> @enderror
            </div>
            @if ($editing)
                <div>
                    <label for="company">Company</label>
                    <input id="company" type="text" name="company" value="{{ old('company', $member->company) }}" maxlength="255">
                    @error('company') <div class="err">{{ $message }}</div> @enderror
                </div>
                <div class="full">
                    <span class="label">Role</span>
                    @include('choice', ['name' => 'role', 'options' => \App\Http\Controllers\TeamController::ROLES, 'value' => $member->role])
                    @if ($self) <div class="hint">You cannot remove your own staff access.</div> @endif
                    @error('role') <div class="err">{{ $message }}</div> @enderror
                </div>
            @endif
            <div class="full">
                <label for="password">{{ $editing ? 'New password' : 'Password' }}@if ($editing) <span class="muted">(leave empty to keep the current one)</span>@endif</label>
                <div style="display:flex;gap:8px">
                    <input id="password" type="password" name="password" {{ $editing ? '' : 'required' }} minlength="8" maxlength="255" autocomplete="new-password" style="flex:1">
                    <button type="button" class="btn" id="gen">Generate</button>
                    <button type="button" class="btn" id="show">Show</button>
                </div>
                <div class="hint">At least 8 characters. Share it with the person securely and ask them to keep it private.</div>
                @error('password') <div class="err">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="actions">
            <button class="btn primary lg" type="submit">{{ $editing ? 'Save changes' : 'Create staff account' }}</button>
            <a class="btn lg" href="{{ route('team.index') }}">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            var pw = document.getElementById('password'), show = document.getElementById('show');
            show.addEventListener('click', function () {
                var hidden = pw.type === 'password';
                pw.type = hidden ? 'text' : 'password'; show.textContent = hidden ? 'Hide' : 'Show';
            });
            document.getElementById('gen').addEventListener('click', function () {
                // 16 random characters from an unambiguous alphabet, via the browser's crypto RNG
                var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789', out = '', buf = new Uint32Array(16);
                crypto.getRandomValues(buf);
                buf.forEach(function (n) { out += chars[n % chars.length]; });
                pw.value = out; pw.type = 'text'; show.textContent = 'Hide';
            });
        })();
    </script>
@endsection
