@extends('layout')
@php
$services=$pages->firstWhere('slug','services');
$address=$profile->show_address?implode(', ', array_filter([$profile->address,$profile->district,trim($profile->state.' '.$profile->pin)])):null;
$category=$categories->firstWhere('id',request()->integer('category_id'));
$search=request()->string('q')->toString();
if($publication){
    $canonicalEdition=$publication['id']!==$publication['current']?'?edition='.$publication['id']:'';
}
$section=$medicine?->name??($category&&$page==='medicines'?$category->name:Str::headline($page));
if($page==='medicines'){
    if($search!=='') $section='Search results · '.$section;
    if($items->currentPage()>1) $section.=' · Page '.$items->currentPage();
}
$title=$page==='home'?$site->name:$section.' · '.$site->name;
$summary=$medicine?->description?:($article?->description?:($seo->description?:$profile->description));
$desc=Str::limit($page==='home'?($summary?:$title):$title.($summary?' — '.$summary:''),160);
$canonical=$base.'/'.(request()->path()==='/'?'':request()->path());
if($page==='medicines'){
 $query=array_filter(['category_id'=>$category?->id,'page'=>$items->currentPage()>1?$items->currentPage():null]);
 if($query)$canonical.='?'.http_build_query($query);
}
if($publication){
 $canonical.=$canonicalEdition;
 $desc=Str::limit($title.' · Published '.$publication['published'],160);
}
$social=$medicine?->image?"/asset/medicines/$medicine->id/image":($seo->social_image?"/asset/seo/$seo->id/social_image":($profile->logo?"/asset/profile/$profile->id/logo":null));
@endphp
@section('meta')
<meta name="description" content="{{$desc}}">
<meta property="og:title" content="{{$page==='home'&&$seo->social_title?$seo->social_title:$title}}">
<meta property="og:description" content="{{$page==='home'&&$seo->social_description?$seo->social_description:$desc}}">
<meta property="og:type" content="website"><meta property="og:url" content="{{$canonical}}"><meta property="og:site_name" content="{{$site->name}}">
@if($social)<meta property="og:image" content="{{$base.$social}}">@endif
@if($search!=='')<meta name="robots" content="noindex,follow">@endif
@if($site->favicon)<link rel="icon" href="/asset/website/{{$site->id}}/favicon">@endif
<link rel="canonical" href="{{$canonical}}">
@endsection
@section('pageLandmarks','classic')
@section('content')
<div class="classic {{$page==='home'?'pharmacy-home':''}}">
<a class="skip" href="#content">Skip to content</a>
@include('themes.classic.navigation')
<main id="content" tabindex="-1">
@if($page==='home')
@include('themes.classic.home')
@else
<nav class="wrap trail" aria-label="Breadcrumb"><a href="/">Home</a><i data-lucide="chevron-right"></i>
@if($medicine||($page==='medicines'&&$category))<a href="/medicines">Medicines</a><i data-lucide="chevron-right"></i>@endif
{{$section}}</nav>
@endif
<div class="wrap bodycopy">
@if($article)<article class="story">@if(!$publication && $page!=='drug-licences')<h1>{{$section}}</h1>@endif<p>{{$article->description}}</p>@if($page==='about'&&$profile->description)<p>{{$profile->description}}</p>@endif</article>@endif
@if($publication)
    @include('themes.classic.publication',$publication)
@elseif($page==='drug-licences')
    <h1>Drug licences</h1>
    @if($licences->isEmpty())<p>No public licences have been listed.</p>@endif
@endif
@if($page==='categories')
    @include('themes.classic.categories')
@endif
@if($page==='medicines'||$medicine||($page==='home' && ($categories->isNotEmpty()||$items->isNotEmpty())))
    @include('themes.classic.catalogue')
@endif
@if($page==='home' && filled($services?->description))
<section class="services blockarea" aria-labelledby="services-title">
    <div><span class="eyebrow"><i data-lucide="heart-handshake"></i> At the pharmacy</span>
    <h2 id="services-title">Our services</h2></div>
    <div><p>{{Str::limit($services->description,400)}}</p>
    <a class="see" href="/services">View services <i data-lucide="arrow-right"></i></a></div>
</section>
@endif
@if($page==='pharmacists'||($page==='home'&&$team->isNotEmpty()))
<section class="blockarea">
@if($page==='pharmacists')<h1>Our pharmacists</h1>
@if($team->isNotEmpty())<p>Updated {{App\Services\Compliance::time((string)$team->max('updated_at'))}}</p>@endif
@else<h2>Our pharmacists</h2>@endif
<div class="public-grid">@forelse($team as $person)<article class="person">
@if($person->photo)<img width="85" height="85" src="/asset/pharmacists/{{$person->id}}/photo" alt="" loading="lazy">@else<i data-lucide="user-round"></i>@endif
@if($page==='pharmacists')<h2>{{$person->name}}</h2>@else<h3>{{$person->name}}</h3>@endif<p>{{$person->qualification}}</p><dl>
<dt>Registration</dt><dd>{{$person->registration}}</dd><dt>Authority</dt><dd>{{$person->authority}}</dd>
@if($person->valid_until)<dt>Registration expiry</dt><dd>{{$person->valid_until}}</dd>@endif</dl></article>
@empty<p>No public pharmacist profiles are available yet.</p>@endforelse</div></section>
@endif
@if(in_array($page,['home','about','contact','drug-licences']))
    @include('themes.classic.information')
@endif
</div></main>
@include('themes.classic.footer')
</div>
@endsection
