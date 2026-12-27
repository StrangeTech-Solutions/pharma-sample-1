@extends('layout',['title'=>'Setup paused · PharmaComply'])
@section('content')
<div class="gate"><section class="gatebox signin">
<div class="wordmark"><span class="mark"><i data-lucide="cross"></i></span>Pharma<strong>Comply</strong></div>
<h1>Setup paused</h1><div class="callout" role="alert"><i data-lucide="shield-alert"></i>{{$reason}}</div>
<p>Check with the administrator before making any changes. Keep your installation files and database intact.</p>
<a href="/install">Check status <i data-lucide="refresh-cw"></i></a>
</section></div>
@endsection
