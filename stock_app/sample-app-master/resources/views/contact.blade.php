@extends('site-layout')
@section('title', 'Contact')

@section('content')
@php $c = config('app.company'); @endphp
<section class="page-hero">
    <div class="wrap">
        <div class="eyebrow">Contact</div>
        <h1>Talk to our team</h1>
        <p>Questions about equipment, a large order or a long-term hire? We are happy to help.</p>
    </div>
    <div class="hazard"></div>
</section>

<section class="section">
    <div class="wrap grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 380px), 1fr)); gap: 32px">
        <div class="card">
            <h2>Get in touch</h2>
            <div class="contact-row"><div class="ico">@include('icon', ['name' => 'phone'])</div><div><strong>Phone</strong><span>{{ $c['phone'] }}</span></div></div>
            <div class="contact-row"><div class="ico">@include('icon', ['name' => 'mail'])</div><div><strong>Email</strong><a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></div></div>
            <div class="contact-row"><div class="ico">@include('icon', ['name' => 'pin'])</div><div><strong>Depot</strong><span>{{ $c['address'] }}</span></div></div>
            <div class="contact-row"><div class="ico">@include('icon', ['name' => 'clock'])</div><div><strong>Opening hours</strong><span>{{ $c['hours'] }}</span></div></div>
        </div>
        <div class="card">
            <h2>Want to rent equipment?</h2>
            <p class="muted">The fastest way is online: pick the equipment, choose your dates and send a request. We reply with a confirmation.</p>
            <div class="actions">
                <a class="btn primary" href="{{ route('catalog.index') }}">Browse the catalogue</a>
                @guest <a class="btn" href="{{ route('register') }}">Create an account</a> @endguest
            </div>
        </div>
    </div>
</section>
@endsection
