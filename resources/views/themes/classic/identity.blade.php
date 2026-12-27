<a class="signature" href="/">
    @if($profile->logo)
        <img alt="" width="40" height="40" src="/asset/profile/{{$profile->id}}/logo">
    @else
        <span><i data-lucide="cross"></i></span>
    @endif
    {{$profile->name}}
</a>
