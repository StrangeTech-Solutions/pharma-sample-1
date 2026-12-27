<footer class="pharmacy-footer">
    <div class="wrap">
        <div>
            @include('themes.classic.identity')
            @if(filled($profile->description))<p>{{Str::limit($profile->description,155)}}</p>@endif
        </div>
        <nav aria-label="Quick links">
            <strong>Quick links</strong>
            <a href="/">Home</a>
            <a href="/medicines">Medicines</a>
            @if($categories->isNotEmpty() || $pages->contains('slug', 'categories'))<a href="/categories">Categories</a>@endif
            @if($team->isNotEmpty())<a href="/pharmacists">Pharmacists</a>@endif
            <a href="/about">About</a>
            <a href="/contact">Contact</a>
        </nav>
        <nav aria-label="Information">
            <strong>Information</strong>
            <a href="/drug-licences">Drug Licences</a>
            @if($publicPrice)<a href="/price-list">Price List</a>@endif
            @if($publicStock)<a href="/weekly-stock">Weekly Stock</a>@endif
            @foreach($pages->whereNotIn('slug',['about','contact','categories','drug-licences',$publicPrice?'price-list':'',$publicStock?'weekly-stock':'']) as $link)
                <a href="/{{$link->slug}}">{{['privacy'=>'Privacy policy','terms'=>'Terms and conditions'][$link->slug]??Str::headline($link->slug)}}</a>
            @endforeach
        </nav>
        <div class="footer-contact">
            <strong>Contact</strong>
            @if($address)<p><i data-lucide="map-pin"></i>{{$address}}</p>@endif
            @if($profile->show_contact)
                <a href="tel:{{$profile->phone}}"><i data-lucide="phone"></i>{{$profile->phone}}</a>
                <a href="mailto:{{$profile->email}}"><i data-lucide="mail"></i>{{$profile->email}}</a>
            @endif
            @if($profile->hours)<p><i data-lucide="clock"></i>{{$profile->hours}}</p>@endif
            @unless($address||$profile->show_contact||$profile->hours)<a href="/contact">Contact the pharmacy</a>@endunless
        </div>
    </div>
    <div class="credits">
        <span>© {{now()->year}} {{$profile->name}}</span>
        <span class="creator">Made with ❤️ by <a href="https://mayankdeveloper.site" target="_blank" rel="noopener noreferrer">Mayank Singh</a></span>
        <a href="/login">Staff sign in <i data-lucide="arrow-up-right"></i></a>
    </div>
</footer>
