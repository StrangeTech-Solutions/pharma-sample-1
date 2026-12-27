@if($profile->show_owner || $licences->isNotEmpty() || $profile->hours || $address || $profile->show_contact || in_array($page,['contact','drug-licences']))
<section class="info" aria-label="Pharmacy information">
    <div>
        <span class="eyebrow"><i data-lucide="store"></i> Pharmacy information</span>
        <h2>{{$profile->name}}</h2>
        @if($pharmacyType)<p>{{ucfirst($pharmacyType)}} pharmacy</p>@endif
        @if($lastDisclosure)<p>Updated {{App\Services\Compliance::time($lastDisclosure)}}</p>@endif
        @if($profile->show_owner)<p>Owner · {{$profile->owner}}</p>@endif
        @if($profile->hours)<p class="line"><i data-lucide="clock"></i>{{$profile->hours}}</p>@endif
        @foreach($licences as $lic)
            <div class="licence">
                <h3>Drug licence · {{$lic->type}}</h3>
                <dl>
                    @if($lic->show_holder&&filled($lic->holder))<dt>Licence holder</dt><dd>{{$lic->holder}}</dd>@endif
                    <dt>Number</dt><dd>{{$lic->number}}</dd>
                    <dt>Expiry date</dt><dd>{{$lic->expires}}</dd>
                    <dt>Review status</dt><dd>{{$lic->status?:'Unverified'}}</dd>
                </dl>
            </div>
        @endforeach
    </div>
    @if($address || $profile->show_contact)
        <div class="reach">
            <h3>Contact the pharmacy</h3>
            @if($profile->show_contact)
                <a class="line" href="tel:{{$profile->phone}}"><i data-lucide="phone"></i>{{$profile->phone}}</a>
                <a class="line" href="mailto:{{$profile->email}}"><i data-lucide="mail"></i>{{$profile->email}}</a>
            @endif
            @if($address)
                <p class="line"><i data-lucide="map-pin"></i>{{$address}}</p>
                @if($profile->maps)<a class="btn" href="{{$profile->maps}}">Get directions <i data-lucide="arrow-up-right"></i></a>@endif
            @endif
            @if($profile->show_contact)
                @foreach(['facebook','instagram'] as $network)
                    @if($profile->$network)<a class="see" href="{{$profile->$network}}">{{ucfirst($network)}} ↗</a>@endif
                @endforeach
            @endif
        </div>
    @elseif($page==='contact' && !$profile->hours)
        <p>Contact details have not been published.</p>
    @endif
</section>
@elseif($page==='home' && $categories->isEmpty() && $team->isEmpty() && !filled($services?->description))
<nav class="explore" aria-label="Explore the pharmacy">
    @foreach([['medicines','pill','Medicine catalogue'],['contact','phone','Contact the pharmacy'],['about','store','About the pharmacy']] as [$path,$icon,$label])
        <a href="/{{$path}}"><i data-lucide="{{$icon}}"></i>{{$label}}<i data-lucide="arrow-right"></i></a>
    @endforeach
</nav>
@endif
