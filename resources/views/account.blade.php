@php require resource_path('views/admin/context.blade.php'); @endphp
@extends('admin.shell')
@section('content')
<div class="lead"><div><h1>My account</h1><p>Manage your administrator identity and sign-in details.</p></div></div>
<form class="panel gridform" method="post">@csrf
<label class="wide">Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
@include('credentials')
<p class="wide">Leave both new password fields blank to keep your current password.</p>
<div class="wide foot actions"><button>Save account</button><a class="btn outline" href="/admin">Cancel</a></div></form>
@endsection
