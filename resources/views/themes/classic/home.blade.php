<section class="welcome" aria-label="Welcome">
    <div class="wrap welcome-inner">
        <div class="welcome-copy">
            <span class="eyebrow"><i data-lucide="heart-pulse"></i> Community pharmacy</span>
            <h1>{{$profile->name}}</h1>
            <p>{{$profile->description ?: 'Search the medicine catalogue or get in touch with the pharmacy.'}}</p>
            <form action="/medicines" class="finder" role="search">
                <i data-lucide="search"></i>
                <input type="search" name="q" aria-label="Search medicines" placeholder="Search medicines">
                <button type="submit">Search</button>
            </form>
            <div class="hero-links">
                <a class="btn browse" href="/medicines">Browse medicines <i data-lucide="arrow-right"></i></a>
                <a class="see" href="/contact"><i data-lucide="message-circle"></i> Contact pharmacy</a>
            </div>
        </div>
        <div class="storefront">@include('themes.classic.shop')</div>
    </div>
</section>
@if($profile->hours || $address || $profile->show_contact)
<div class="visit-strip">
    <div class="wrap">
        @if($profile->hours)
            <div><i data-lucide="clock"></i><div><strong>Opening hours</strong><span>{{$profile->hours}}</span></div></div>
        @endif
        @if($address)
            <div><i data-lucide="map-pin"></i><div><strong>Visit us</strong><span>{{$address}}</span></div></div>
        @endif
        @if($profile->show_contact)
            <div><i data-lucide="phone"></i><div><strong>Call the pharmacy</strong><a href="tel:{{$profile->phone}}">{{$profile->phone}}</a></div></div>
        @endif
    </div>
</div>
@endif
