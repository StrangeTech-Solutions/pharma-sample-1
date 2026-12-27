@php require resource_path('views/admin/context.blade.php'); @endphp
@extends('admin.shell')
@section('content')
<div class="lead screen"><div><h1>QR posters</h1><p>Share your public website with visitors.</p></div><button onclick="print()"><i data-lucide="printer"></i>Print poster</button></div>
<div class="columns"><section class="panel poster"><div class="paper"><h2>{{$store}}</h2><p>Scan to visit our {{request()->boolean('catalogue')?'medicine catalogue':'website'}}</p>
<img src="{{request()->fullUrlWithQuery(['formatType'=>'png'])}}" alt="QR code for {{$url}}"><b>{{$url}}</b></div></section>
<section class="panel screen"><h2>Destination</h2><p>Select where the QR code takes visitors.</p>
<nav class="actions foot" aria-label="QR destination">
@foreach(['Homepage','Catalogue'] as $dest)
<a class="btn {{request()->boolean('catalogue')===$loop->last?'':'outline'}}" @if(request()->boolean('catalogue')===$loop->last)aria-current="page"@endif href="/admin/qr{{$loop->last?'?catalogue=1':''}}">{{$dest}}</a>
@endforeach</nav>
<div class="foot"><h2>Download code</h2><p>Use PNG for screens or SVG for scalable print artwork.</p>
<div class="actions">@foreach(['png','svg'] as $type)<a class="btn outline" href="{{request()->fullUrlWithQuery(['formatType'=>$type,'download'=>1])}}"><i data-lucide="download"></i>{{strtoupper($type)}}</a>@endforeach</div></div>
<div class="foot"><p>Check the address before printing. You can change the public URL in <a href="/admin/system">System settings</a>.</p></div></section></div>
@endsection
