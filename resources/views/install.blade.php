@extends('layout',['title'=>'Installation · PharmaComply'])
@section('content')
@php
$steps=['Welcome','Server checks','Database','Pharmacy','Administrator','Website theme','Installation'];
$busy=['Starting…','Checking server…','Testing connection…','Saving pharmacy…','Saving account…','Confirming…','Installing…'][$step-1];
@endphp
<div class="gate">
<section class="gatebox wizardbox">
<div class="steps"><div class="wordmark"><span class="mark"><i data-lucide="cross"></i></span>Pharma<strong>Comply</strong></div>
<ol aria-label="Installation progress">@foreach($steps as $label)
<li class="{{$loop->iteration<$step?'done':''}}" @if($step===$loop->iteration)aria-current="step"@endif><span>@if($loop->iteration<$step)<i data-lucide="check" aria-label="Completed"></i>@else{{$loop->iteration}}@endif</span>{{$label}}</li>
@endforeach</ol></div>
<div class="stage"><small>STEP {{$step}} OF 7</small><progress value="{{$step}}" max="7" aria-label="Installation step"></progress>
<h1>{{['Welcome to PharmaComply','Server requirements','Connect your database','Your pharmacy','Administrator account','Classic Medical','Ready to install'][$step-1]}}</h1>
@include('auth.status')
<form method="post" enctype="multipart/form-data" data-busy="{{$busy}}">@csrf<input type="hidden" name="step" value="{{$step}}">
<div class="gridform">
@switch($step)
@case(1)
<p class="wide">Set up your pharmacy website, medicine catalogue and stock register. Have these details ready before you start.</p>
<ul class="wide checklist"><li><i data-lucide="database"></i>An empty MySQL 8 database and its credentials</li><li><i data-lucide="store"></i>Pharmacy details and drug licence</li><li><i data-lucide="user-round"></i>An administrator email and a strong password</li></ul>
<div class="wide callout approval"><i data-lucide="shield-alert"></i><div>
<strong>Approve this browser</strong>
<p>In your hosting file manager, open <code>storage/app/private</code> and create one empty file named</p>
<code data-approval>{{$approval}}</code>
<p>Use only the name shown in your own browser. Keep this file until setup finishes. Approval expires one hour after opening this page. Remove old approve- files before restarting.</p>
</div></div>
@break
@case(2)
<p class="wide">Upload limit · {{ini_get('upload_max_filesize')}}. Resolve failed checks with your hosting provider before continuing.</p>
<ul class="wide checklist">@foreach($checks as $check=>$ok)<li>{{$check}}<b class="{{$ok?'pass':'fail'}}">{{$ok?'✓ PASS':'✗ FAIL'}}</b></li>@endforeach</ul>
@if(in_array(false,$checks,true))<a class="wide" href="/install">Check again <i data-lucide="refresh-cw"></i></a>@endif
@break
@case(3)
<p class="wide">Use a dedicated empty database. The connection will be tested before continuing. Re-enter the connection details after an error.</p>
@include('fields',['fields'=>['host'=>['string',true],'port'=>['int',true],'database'=>['string',true],'username'=>['string',true],'password'=>['password',true]],'edit'=>(object)['host'=>'127.0.0.1','port'=>3306]])
@break
@case(4)
<p class="wide">Your database connection passed. Contact and licence details start private.</p>
@include('fields',['fields'=>array_slice(App\Models\Entry::fields('profile'),0,9),'edit'=>null])
<h2 class="wide">Drug licence</h2>
@include('fields',['fields'=>['number'=>['string',true],'type'=>['string',true],'expires'=>['date',true]]])
@break
@case(5)
<p class="wide">Create the account you will use to manage your pharmacy.</p>
@include('credentials')
@break
@case(6)
<p class="wide">Preview your public pharmacy website. You can update the pharmacy profile after signing in.</p>
<div class="wide">@include('themes.classic.hero',['name'=>session('setup.profile.name')])</div>
<label class="wide"><input type="radio" name="theme" value="classic" checked> Classic Medical · Default theme</label>
@break
@case(7)
<p class="wide">Confirm your details before creating the database tables and permanently locking installation.</p>
<ul class="wide checklist"><li>Pharmacy <b>{{session('setup.profile.name')}}</b></li><li>Administrator <b>{{session('setup.admin.name')}}</b></li><li>Website <b>Classic Medical</b></li></ul>
<div class="wide callout"><i data-lucide="clock"></i>Keep this page open. You will see the sign-in screen when installation succeeds.</div>
@endswitch
</div>
<button type="submit" @disabled($step===2 && in_array(false,$checks,true))>{{['Start installation','Continue','Test connection & continue','Save pharmacy','Save account','Confirm theme','Install PharmaComply'][$step-1]}} <i data-lucide="arrow-right"></i></button>
<div class="waiting" role="status" aria-live="polite">{{$busy}}<progress aria-label="{{$busy}}"></progress></div>
</form></div></section></div>
@endsection
