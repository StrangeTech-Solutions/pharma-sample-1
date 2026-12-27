@php require resource_path('views/admin/context.blade.php'); @endphp
@extends('admin.shell')
@section('content')
<div class="lead"><div><h1>Dashboard</h1><p>{{$store}} <span>·</span> {{today()->format('l, j F Y')}}</p></div>
<div class="actions"><a class="btn outline" href="/admin/batches/new"><i data-lucide="package-plus"></i>Receive stock</a><a class="btn" href="/admin/medicines/new"><i data-lucide="plus"></i>Add medicine</a></div></div>
@php
$total=$stats['Total medicines'];$lowCount=$stats['Low stock'];$ok=$stats['In stock']-$lowCount;$out=$stats['Out of stock'];
$parts=[['Adequate',$ok,'teal'],['Low stock',$lowCount,'amber'],['Out of stock',$out,'rose']];
@endphp
<div class="metrics">
@foreach([['Total medicines','pill','blue','medicines'],['In stock','package-check','teal','medicines'],['Low stock','trending-down','amber','#alerts'],['Out of stock','package-x','rose','medicines']] as [$label,$ico,$tone,$link])
<a class="panel metric {{$tone}}" href="{{str_starts_with($link,'#')?$link:'/admin/'.$link}}"><span class="stamp"><i data-lucide="{{$ico}}"></i></span><span>{{$label}}<strong>{{number_format($stats[$label])}}</strong></span></a>
@endforeach
</div>
<div class="columns">
<section class="panel"><h2>Stock overview</h2><p>Last update · {{$last??'No transactions yet'}}</p>
<div class="distribution">
<div class="ring" aria-hidden="true" style="--a:{{$ok*100/max($total,1)}}%;--b:{{($ok+$lowCount)*100/max($total,1)}}%;--end:{{$total?'var(--red)':'var(--line)'}}"><div><b>{{$total?round(100*$stats['In stock']/$total).'%':'—'}}</b>In stock</div></div>
<div class="legend">@foreach($parts as [$l,$v,$tone])<div class="{{$tone}}"><i></i>{{$l}}<b>{{$v}}</b></div>@endforeach</div>
</div><div class="split foot"><a href="/admin/categories">{{$stats['Categories']}} categories</a><a href="/admin/batches">View inventory <i data-lucide="arrow-right"></i></a></div></section>
<section class="panel" id="alerts"><div class="split"><h2>Needs attention</h2><span class="tag amber">{{$low->count()+$batches->count()+$licences->count()}} alerts</span></div>
<p>Expired or due within 60 days · Low stock at {{$settings->threshold}} units or fewer</p>
<div class="alerts">
@foreach($low as $m)<a href="/admin/medicines/{{$m->id}}"><i data-lucide="trending-down"></i>{{$m->name}}<span class="tag amber">{{$m->batches_sum_available}} left</span></a>@endforeach
@foreach(['batches'=>$batches,'licences'=>$licences] as $kind=>$items)
@foreach($items as $item)<a href="/admin/{{$kind}}/{{$item->id}}"><i data-lucide="calendar-clock"></i>{{$kind==='batches'?'Batch':'Licence'}} {{$item->number}}<span class="tag {{$item->expires<=today()->toDateString()?'rose':'amber'}}">{{$item->expires}}</span></a>@endforeach
@endforeach
@if($low->isEmpty()&&$batches->isEmpty()&&$licences->isEmpty())<div class="empty"><i data-lucide="shield-check"></i><b>No active alerts</b><p>Low stock and upcoming expiries will appear here.</p></div>@endif
</div></section>
</div>
<div class="columns wideleft">
<section class="panel"><div class="split"><h2>Recent stock movements</h2><a href="/admin/transactions">View all <i data-lucide="arrow-right"></i></a></div>
@forelse($recent as $tx)<a class="movement" href="/admin/batches/{{$tx->batch_id}}"><span class="stamp {{$tx->change>0?'teal':'rose'}}"><i data-lucide="{{$tx->change>0?'arrow-down-left':'arrow-up-right'}}"></i></span><div>Batch {{$numbers[$tx->batch_id]}}<p>{{$tx->reason}}</p></div><span>{{sprintf('%+d',$tx->change)}}<p>{{$tx->created_at->format('j M, H:i')}}</p></span></a>
@empty<div class="empty"><i data-lucide="arrow-left-right"></i><b>No movements recorded</b><a href="/admin/batches/new">Receive your first batch →</a></div>@endforelse</section>
<div class="profile-stack"><section class="panel profile"><span class="stamp blue"><i data-lucide="store"></i></span><h2>Pharmacy profile</h2><div class="split"><p>Profile completeness</p><b>{{$stats['Profile complete']}}</b></div><progress max="100" value="{{(int)$stats['Profile complete']}}" aria-label="Profile completeness"></progress><a href="/admin/profile">Review profile <i data-lucide="arrow-right"></i></a></section>
<section class="panel shortcuts">
<h2>Quick actions</h2>
@foreach([['qr','qr-code','Print pharmacy QR'],['pages','files','Manage pages'],['backups','database-backup','Backup and restore']] as [$path,$icon,$title])
<a href="/admin/{{$path}}"><i data-lucide="{{$icon}}"></i>{{$title}}<i data-lucide="arrow-up-right"></i></a>
@endforeach
</section></div>
</div>
@endsection
