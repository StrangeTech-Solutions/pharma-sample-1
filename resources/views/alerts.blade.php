@php require resource_path('views/admin/context.blade.php'); @endphp
@extends('admin.shell')
@section('content')
@php($expiryCount = $batches->count() + $licences->count())
<div class="lead">
    <div>
        <h1>Expiry &amp; low stock</h1>
        <p>Expired or due within 60 days · Low stock at {{$settings->threshold}} units or fewer</p>
    </div>
    <nav class="actions" aria-label="Filter alerts">
        @foreach(['all'=>['All', $expiryCount+$low->count()], 'low'=>['Low stock', $low->count()], 'expiry'=>['Expiry', $expiryCount]] as $type=>[$label,$count])
            <a href="/admin/alerts{{$type==='all'?'':'?type='.$type}}" class="btn {{$type===$filter?'':'outline'}}" @if($type===$filter) aria-current="page" @endif>{{$label}} · {{$count}}</a>
        @endforeach
    </nav>
</div>
@if($filter!=='expiry')
<section class="panel">
    <div class="split"><h2>Low stock</h2><a href="/admin/batches/new">Receive stock <i data-lucide="package-plus"></i></a></div>
    @forelse($low as $medicine)
        <a class="movement" href="/admin/medicines/{{$medicine->id}}">
            <span class="stamp amber"><i data-lucide="trending-down"></i></span>
            <div>{{$medicine->name}}<p>Available units</p></div>
            <span class="tag amber">{{$medicine->batches_sum_available}} left</span>
        </a>
    @empty
        <p>No medicines are running low.</p>
    @endforelse
</section>
@endif
@if($filter!=='low')
@foreach(['batches'=>['Batch expiry',$batches], 'licences'=>['Licence expiry',$licences]] as $kind=>[$title,$items])
<section class="panel">
    <div class="split"><h2>{{$title}}</h2><a href="/admin/{{$kind}}">All {{$kind}} <i data-lucide="arrow-right"></i></a></div>
    @forelse($items as $item)
        @php($expired = $item->expires <= today()->toDateString())
        <a class="movement" href="/admin/{{$kind}}/{{$item->id}}">
            <span class="stamp {{$expired?'rose':'amber'}}"><i data-lucide="calendar-clock"></i></span>
            <div>{{$kind==='batches' ? $names[$item->medicine_id] : $item->type}}
                <p>{{$item->number}} @if($kind==='batches') · {{$item->available}} units @endif</p>
            </div>
            <span><b class="tag {{$expired?'rose':'amber'}}">{{$expired?'Expired':'Due soon'}}</b><p>{{$item->expires}}</p></span>
        </a>
    @empty
        <p>No {{$kind}} have expired or are due within 60 days.</p>
    @endforelse
</section>
@endforeach
@endif
@endsection
