<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{$heading}} · PharmaComply</title><link rel="stylesheet" href="/app.css"><script defer src="/icons.js"></script><script defer src="/alpine.js"></script></head>
<body class="desk" x-data="{menu:false,small:localStorage.nav==='small',night:localStorage.dark==='1'}" :class="{dark:night,mini:small}" @resize.window="if(innerWidth>940)menu=false" @keydown.escape.window="if(menu){menu=false;$nextTick(()=>$refs.toggle.focus())}">
<script>if(localStorage.dark==='1')document.body.classList.add('dark')</script>
<a class="skip" href="#work" :inert="menu">Skip to content</a>
<div class="veil" x-show="menu" x-cloak @click="menu=false;$nextTick(()=>$refs.toggle.focus())"></div>
<aside :class="{shown:menu}" id="side" aria-label="Administration" @click="if($event.target.closest('a'))menu=false">
<a class="wordmark" href="/admin" aria-label="{{$store}} dashboard"><span class="mark"><i data-lucide="cross"></i></span><span class="brand-title" title="{{$store}}">{{$store}}<small>PharmaComply</small></span></a>
<button class="closeNav plain" aria-label="Close navigation" @click="menu=false;$nextTick(()=>$refs.toggle.focus())"><i data-lucide="x"></i></button><nav>@foreach($groups as $section=>$links)
<div class="section">{{$section}}</div>
@foreach($links as $path=>[$label,$icon])
<a href="/admin{{$path?'/'.$path:''}}" aria-label="{{$label}}" title="{{$label}}" @if($key===$path) aria-current="page" @endif><i data-lucide="{{$icon}}"></i><span>{{$label}}</span></a>
@if($path==='batches')
<a href="/admin#alerts" title="Expiry and low stock" aria-label="Expiry and low stock"><i data-lucide="calendar-clock"></i><span>Expiry &amp; low stock</span></a>
@endif
@endforeach
@endforeach</nav>
<form method="post" action="/admin/logout">@csrf<button aria-label="Sign out" title="Sign out" class="plain"><i data-lucide="log-out"></i><span>Sign out</span></button></form>
</aside>
<div class="frame" :inert="menu">
<header class="bar">
<button class="plain toggle" x-ref="toggle" aria-controls="side" aria-label="Toggle navigation" :aria-expanded="innerWidth<=940?menu:!small" @click="if(innerWidth<=940){menu=true;$nextTick(()=>document.querySelector('.closeNav').focus())}else{small=!small;localStorage.nav=small?'small':'full'}"><i data-lucide="panel-left"></i></button>
<nav class="crumb" aria-label="Breadcrumb"><a href="/admin">Workspace</a><i data-lucide="chevron-right"></i><a href="/admin/{{$key}}">{{$heading}}</a>@if(request()->segment(3))<i data-lucide="chevron-right"></i>{{request()->segment(3)==='new'?'New':'#'.request()->segment(3)}}@endif</nav>
<form class="quick-search" action="/admin/medicines" role="search">
    <i data-lucide="search"></i>
    <input type="search" name="q" placeholder="Search medicines" aria-label="Search medicines">
</form>
<a aria-label="View website" class="visit" href="/pharmacy" target="_blank" rel="noopener"><i data-lucide="external-link"></i><span>View website</span></a>
<button class="plain" @click="night=!night;localStorage.dark=night?1:0" :aria-label="night?'Use light mode':'Use dark mode'"><span x-show="!night"><i data-lucide="moon"></i></span><span x-show="night" x-cloak><i data-lucide="sun"></i></span></button>
<div class="account-area" x-data="{open:false}" @click.outside="open=false" @keydown.escape="open=false;$refs.account.focus()" @focusin.window="if(!$el.contains($event.target))open=false">
    <button class="plain identity" x-ref="account" @click="open=!open" :aria-expanded="open" aria-controls="profile-links" aria-label="Account options">
        <b>{{Str::upper(Str::substr(auth()->user()->name,0,1))}}</b>
        <span>{{auth()->user()->name}}<small>Administrator</small></span>
        <i data-lucide="chevron-down"></i>
    </button>
    <div class="profile-links" id="profile-links" x-show="open" x-cloak>
        <a href="/admin/account"><i data-lucide="user-round"></i>My account</a>
        <a href="/admin/system"><i data-lucide="settings"></i>System settings</a>
        <form method="post" action="/admin/logout">@csrf<button class="plain"><i data-lucide="log-out"></i>Sign out</button></form>
    </div>
</div>
</header>
<main id="work" tabindex="-1">
@if(session('notice'))<div class="flash" role="status" x-init="setTimeout(()=>$el.remove(),5500)"><i data-lucide="circle-check"></i>{{session('notice')}}</div>@endif
@if($errors->any())<div role="alert" class="problem" tabindex="-1" x-init="$el.focus()">@foreach($errors->all() as $e)<div>{{$e}}</div>@endforeach</div>@endif
@yield('content')
</main></div>
<dialog id="confirmAction" aria-labelledby="message"><h2 id="message"></h2><p>This action cannot be undone.</p><div class="actions"><button class="outline" autofocus type="button" onclick="this.closest('dialog').close()">Cancel</button><button class="danger" type="button" id="proceed">Confirm</button></div></dialog>
<script>
document.addEventListener('DOMContentLoaded',()=>{lucide.createIcons();const active=document.querySelector('aside [aria-current]');if(active)active.scrollIntoView({block:'nearest'})});
const modal=document.getElementById('confirmAction');
document.addEventListener('submit',e=>{
 const f=e.target,b=e.submitter;
 if(e.defaultPrevented)return;
 if(f.getAttribute('aria-busy')==='true'){e.preventDefault();return}
 if(f.dataset.confirm&&!f.dataset.approved){
  e.preventDefault();modal.querySelector('h2').textContent=f.dataset.confirm;
  modal.querySelector('#proceed').onclick=()=>{modal.close();f.dataset.approved='yes';f.requestSubmit(b)};modal.showModal();return
 }
 f.setAttribute('aria-busy','true');
 if(b){b.disabled=true;b.textContent=f.dataset.busy||(f.method==='get'?'Searching…':'Saving…')}
});
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
</script>
</body></html>