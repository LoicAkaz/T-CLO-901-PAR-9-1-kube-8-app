@extends('site-layout')
@section('title', 'Services')
@section('description', 'Equipment rental, construction supplies, safety gear, maintenance and advice for contractors and builders.')

@section('content')
<section class="page-hero">
    <div class="wrap">
        <div class="eyebrow">Our services</div>
        <h1>Built around how construction really works</h1>
        <p>Short jobs, long projects, last-minute changes. Here is how we keep your site equipped and moving.</p>
    </div>
    <div class="hazard"></div>
</section>

<section class="section">
    <div class="wrap">
        <div class="grid cols-3">
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'key'])</div>
                <h3>Equipment rental</h3>
                <p>Hire professional tools and machinery by the day, with prices shown upfront.</p>
                <ul>
                    <li>Power tools, hand tools, compactors, mixers</li>
                    <li>Scaffolding, props and formwork</li>
                    <li>Lifting and handling equipment</li>
                    <li>Book and track requests online</li>
                </ul>
            </div>
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'box'])</div>
                <h3>Construction supplies</h3>
                <p>Consumables and materials kept in stock so you do not stop for a missing item.</p>
                <ul>
                    <li>Cement, rebar and masonry supplies</li>
                    <li>Cutting discs and fixings</li>
                    <li>Electrical and site distribution</li>
                    <li>Quotes for bulk orders</li>
                </ul>
            </div>
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'shield'])</div>
                <h3>Safety equipment</h3>
                <p>Protective gear and fall-protection equipment for every member of the crew.</p>
                <ul>
                    <li>Helmets, boots and gloves</li>
                    <li>Harnesses and lanyards</li>
                    <li>Kit for new crews and projects</li>
                </ul>
            </div>
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'wrench'])</div>
                <h3>Maintenance &amp; readiness</h3>
                <p>Rental equipment is inspected between hires. Anything that needs attention is taken out of circulation until it is fixed.</p>
            </div>
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'truck'])</div>
                <h3>Delivery on request</h3>
                <p>Collect from our depot, or ask us about delivery to your site for larger items.</p>
            </div>
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'user'])</div>
                <h3>Advice &amp; project support</h3>
                <p>Tell us about the job and we will suggest the equipment and quantities that fit it, and help you plan longer hires.</p>
            </div>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="wrap">
        <div><h2>See what is available right now</h2><p>Browse the catalogue and request your dates in a few clicks.</p></div>
        <div class="actions">
            <a class="btn dark lg" href="{{ route('catalog.index') }}">Rental catalogue</a>
            <a class="btn lg" href="{{ route('contact') }}">Ask a question</a>
        </div>
    </div>
</section>
@endsection
