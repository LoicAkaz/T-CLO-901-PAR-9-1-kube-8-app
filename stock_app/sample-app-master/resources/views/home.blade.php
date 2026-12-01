@extends('site-layout')
@section('title', config('app.company.name') . ' – Construction equipment rental & supply')
@section('description', 'Rent construction equipment online: power tools, scaffolding, lifting gear and more. Book in minutes, collect from our depot.')

@section('content')
<section class="hero">
    <div class="wrap">
        <div>
            <div class="eyebrow">Construction equipment hire &amp; supply</div>
            <h1>The right equipment, <em>ready when your site is.</em></h1>
            <p class="lead">Rent power tools, scaffolding, lifting gear and heavy machinery from one trusted depot. Check availability online, book in minutes, collect and get building.</p>
            <div class="actions">
                <a class="btn primary lg" href="{{ route('catalog.index') }}">Browse the catalogue @include('icon', ['name' => 'arrow-right'])</a>
                <a class="btn ghost lg" href="{{ route('services') }}">Our services</a>
            </div>
            <div class="hero-stats">
                <div><strong>{{ $rentableCount }}</strong><span>items to rent</span></div>
                <div><strong>{{ $categoryCount }}</strong><span>equipment categories</span></div>
                <div><strong>24/7</strong><span>online booking</span></div>
            </div>
        </div>
        <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 480 380" fill="none" stroke="#ffc400" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 340h448" stroke="#4b5663"/>
                <rect x="320" y="196" width="116" height="144" stroke="#4b5663"/>
                <path d="M320 228h116M320 260h116M320 292h116M352 196v144M404 196v144" stroke="#3a4552" stroke-width="2"/>
                <path d="M150 340V92M190 340V92"/>
                <path d="M150 340l40-40-40-40 40-40-40-40 40-40-40-40" stroke-width="2"/>
                <path d="M190 340l-40-40 40-40-40-40 40-40-40-40 40-40" stroke-width="2" opacity=".55"/>
                <rect x="136" y="60" width="68" height="32" rx="4" fill="#ffc400" stroke="none"/>
                <path d="M52 60h352"/>
                <path d="M150 60l20-44 20 44M170 16L396 60M170 16L68 60" stroke-width="2.5"/>
                <rect x="52" y="60" width="34" height="26" fill="#ffc400" stroke="none"/>
                <path d="M330 60v96"/><path d="M322 60h16"/>
                <path d="M330 156v10a8 8 0 1 1-8 8" stroke-width="2.5"/>
                <rect x="298" y="196" width="64" height="38" rx="3" stroke-width="2.5"/>
                <path d="M298 196l32-18 32 18" stroke-width="2"/>
            </svg>
        </div>
    </div>
    <div class="hazard"></div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">What we do</div>
            <h2>Everything your crew needs, from one place</h2>
            <p>From a single drill for the weekend to full scaffolding for a multi-storey build.</p>
        </div>
        <div class="grid cols-3">
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'key'])</div>
                <h3>Equipment rental</h3>
                <p>Daily hire of professional-grade tools and machinery, kept serviced and ready.</p>
                <ul><li>Transparent daily rates</li><li>Live availability online</li><li>Flexible hire periods</li></ul>
            </div>
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'box'])</div>
                <h3>Supplies &amp; safety gear</h3>
                <p>Consumables, fixings and personal protective equipment, in stock for your crew.</p>
                <ul><li>Helmets, harnesses, boots</li><li>Cement, rebar, discs</li><li>Bulk orders welcome</li></ul>
            </div>
            <div class="feature">
                <div class="ico">@include('icon', ['name' => 'wrench'])</div>
                <h3>Advice &amp; support</h3>
                <p>Not sure what fits the job? Our team helps you choose the right equipment.</p>
                <ul><li>Practical recommendations</li><li>Handover guidance</li><li>Help when you need it</li></ul>
            </div>
        </div>
        <p class="center" style="margin-top:30px"><a class="btn" href="{{ route('services') }}">See all services @include('icon', ['name' => 'arrow-right'])</a></p>
    </div>
</section>

@if ($featured->isNotEmpty())
<section class="section alt">
    <div class="wrap">
        <div class="section-head">
            <div class="eyebrow">Rental catalogue</div>
            <h2>Popular equipment to hire</h2>
            <p>Book online and pick it up from our depot.</p>
        </div>
        <div class="grid cols-3">
            @foreach ($featured as $e)
                @include('item-card', ['e' => $e])
            @endforeach
        </div>
        <p class="center" style="margin-top:34px"><a class="btn dark lg" href="{{ route('catalog.index') }}">View the full catalogue @include('icon', ['name' => 'arrow-right'])</a></p>
    </div>
</section>
@endif

<section class="section dark">
    <div class="wrap">
        <div class="section-head">
            <div class="eyebrow">How it works</div>
            <h2>Renting in four simple steps</h2>
        </div>
        <div class="grid cols-4 steps">
            <div class="step"><h3>Browse</h3><p>Find the equipment you need in our online catalogue.</p></div>
            <div class="step"><h3>Request</h3><p>Pick your dates and quantity. You see the total price straight away.</p></div>
            <div class="step"><h3>Confirmation</h3><p>Our team checks availability and confirms your booking.</p></div>
            <div class="step"><h3>Collect &amp; return</h3><p>Pick up at the depot, use it, bring it back on the agreed date.</p></div>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="wrap">
        <div><h2>Ready to book your equipment?</h2><p>Create a free account and send your first rental request today.</p></div>
        <div class="actions">
            <a class="btn dark lg" href="{{ route('register') }}">Create an account</a>
            <a class="btn lg" href="{{ route('contact') }}">Talk to us</a>
        </div>
    </div>
</section>
@endsection
