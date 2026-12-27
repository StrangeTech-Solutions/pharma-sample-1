@php require resource_path('views/admin/context.blade.php'); @endphp
@extends('admin.shell')
@section('content')
<div class="lead screen"><div><h1>QR posters</h1><p>Share your public website with visitors.</p></div><button onclick="print()"><i data-lucide="printer"></i>Print poster</button></div>
<div class="columns"><section class="panel poster"><div class="paper">@if($profile->logo)<img class="poster-logo" src="/asset/profile/{{$profile->id}}/logo" alt="">@endif
<h2>{{$store}}</h2><p>Scan for pharmacy information · {{$destinations[$dest]}}</p>
<img src="{{request()->fullUrlWithQuery(['formatType'=>'png'])}}" alt="QR code for {{$url}}"><b>{{$url}}</b></div></section>
<section class="panel screen"><h2>Destination</h2><p>Select where the QR code takes visitors.</p>
<nav class="actions foot" aria-label="QR destination">
@foreach($destinations as $path=>$label)
<a class="btn {{$dest===$path?'':'outline'}}" @if($dest===$path)aria-current="page"@endif href="/admin/qr?destination={{$path}}">{{$label}}</a>
@endforeach</nav>
@if(($dest==='price-list'&&!($config->price_public&&$config->price_id))||($dest==='weekly-stock'&&!($config->stock_public&&$config->stock_id)))
<p role="alert">This destination is not public yet. Publish and test it before printing.</p>@endif
<div class="foot"><h2>Download code</h2><p>Use PNG for screens or SVG for scalable print artwork.</p>
<div class="actions">@foreach(['png','svg'] as $type)<a class="btn outline" href="{{request()->fullUrlWithQuery(['formatType'=>$type,'download'=>1])}}"><i data-lucide="download"></i>{{strtoupper($type)}}</a>@endforeach</div></div>
<div class="foot"><p>Check the address before printing. You can change the public URL in <a href="/admin/system">System settings</a>.</p></div></section></div>
@endsection
