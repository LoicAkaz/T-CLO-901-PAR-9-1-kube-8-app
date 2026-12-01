@extends('site-layout')
@section('title', 'About us')
@section('description', 'Who we are: a construction equipment rental and supply company focused on reliable equipment and straightforward service.')

@section('content')
<section class="page-hero">
    <div class="wrap">
        <div class="eyebrow">About us</div>
        <h1>Reliable equipment. Straight answers.</h1>
        <p>We help builders and contractors get the equipment they need, without the paperwork and phone tag.</p>
    </div>
    <div class="hazard"></div>
</section>

<section class="section">
    <div class="wrap grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 380px), 1fr)); gap: 48px; align-items: start">
        <div class="prose">
            <div class="section-head" style="margin-bottom:20px"><div class="eyebrow">Our story</div><h2>Made for people who build</h2></div>
            <p>{{ config('app.company.name') }} supplies and rents construction equipment to contractors, tradespeople and private builders. We know that a missing tool or a late delivery can stop a whole site, so we focus on the basics: equipment that works, clear prices and honest availability.</p>
            <p>Our stock is managed in a live system, so the catalogue you see online reflects what is actually in the depot. When you send a request, our team confirms it quickly and has your equipment ready for collection.</p>
        </div>
        <div class="value-list">
            <div class="feature"><div class="ico">@include('icon', ['name' => 'check'])</div><h3>Equipment you can trust</h3><p>Checked between hires; anything faulty is taken out of circulation.</p></div>
            <div class="feature"><div class="ico">@include('icon', ['name' => 'trending'])</div><h3>Clear pricing</h3><p>You see the daily rate and the total before you send a request.</p></div>
            <div class="feature"><div class="ico">@include('icon', ['name' => 'user'])</div><h3>People who pick up the phone</h3><p>A real team that understands construction and helps you choose.</p></div>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="wrap">
        <div><h2>Let us equip your next project</h2><p>Create an account to request equipment, or get in touch with a question.</p></div>
        <div class="actions">
            <a class="btn dark lg" href="{{ route('register') }}">Create an account</a>
            <a class="btn lg" href="{{ route('contact') }}">Contact us</a>
        </div>
    </div>
</section>
@endsection
