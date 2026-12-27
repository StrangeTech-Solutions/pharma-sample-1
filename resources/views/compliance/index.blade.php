@php require resource_path('views/admin/context.blade.php'); @endphp
@extends('admin.shell')
@section('content')
<div class="lead">
  <div><h1>{{$heading}}</h1><p>{{$store}} · {{$config->pharmacy_type ? ucfirst($config->pharmacy_type).' pharmacy' : 'Type pending verification'}}</p></div>
  <div class="actions">
    @if($section!=='compliance')<a href="/admin/compliance" class="btn outline">Overview</a>@endif
    @if($section!=='compliance-settings')<a href="/admin/compliance-settings" class="btn"><i data-lucide="sliders-horizontal"></i>Settings</a>@endif
  </div>
</div>
<div class="compliance">
@include('compliance.'.(isset($kind)?'publication':$section))
</div>
@endsection
