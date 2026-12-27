@php require resource_path('views/admin/context.blade.php'); @endphp
@extends('admin.shell')
@section('content')
<div class="lead"><div><h1>Database backups</h1><p>Encrypted snapshots of pharmacy records and settings.</p></div>
<form action="/admin/backups/create" method="post" data-busy="Creating backup…">@csrf<button><i data-lucide="database"></i>Create backup</button><div class="waiting" role="status">Encrypting records…<progress aria-label="Creating backup"></progress></div></form></div>
<div class="panel hint"><i data-lucide="shield-alert"></i><div><b>Keep a separate recovery copy</b><p>Snapshots exclude uploads and accounts. Save a full database export, private files and the original application key securely. Losing the key can make these backups unreadable.</p></div></div>
<section class="panel"><div class="split"><h2>Backup history</h2><span class="tag blue">{{$files->count()}} saved</span></div>
@forelse($files as $file)
<details class="foot snapshot" @if($errors->any()&&old('snapshot')===$file)open @endif>
<summary><i data-lucide="archive"></i>{{\Carbon\Carbon::createFromFormat('YmdHis',substr($file,0,14))->format('j M Y, H:i:s')}} <i data-lucide="chevron-down"></i></summary>
<p>{{$file}}</p><a class="btn outline" href="/admin/backups/{{$file}}"><i data-lucide="download"></i>Download encrypted copy</a>
<form class="gridform foot" method="post" action="/admin/backups/{{$file}}" data-confirm="Replace current pharmacy records with this snapshot?" data-busy="Restoring…">@csrf
<input type="hidden" name="snapshot" value="{{$file}}">
<div class="wide"><h2>Restore snapshot</h2><p>This replaces pharmacy records and inventory. Make a current backup first and pause other changes.</p></div>
<label>Type RESTORE to confirm<input name="confirm" pattern="RESTORE" required autocomplete="off"></label><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
<div class="wide"><button class="danger">Restore</button><div class="waiting" role="status">Validating and restoring…<progress aria-label="Restoring backup"></progress></div></div></form></details>
@empty<div class="empty"><i data-lucide="database"></i><b>No backups yet</b><p>Create your first snapshot to start a recovery history.</p></div>@endforelse</section>
@endsection
