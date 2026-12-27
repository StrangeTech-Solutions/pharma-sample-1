@extends('layout',['title'=>'Administrator sign in · PharmaComply'])
@section('content')
<div class="gate">
<section class="gatebox login-shell">
<aside class="login-brand">
    <div class="wordmark"><span class="mark"><i data-lucide="cross"></i></span>Pharma<strong>Comply</strong></div>
    @include('themes.classic.shop')
    <p>Pharmacy management</p>
</aside>
<div class="signin">
<div class="wordmark"><span class="mark"><i data-lucide="cross"></i></span>Pharma<strong>Comply</strong></div>
<span class="login-kicker"><i data-lucide="lock-keyhole"></i> Staff access</span><h1>Administrator sign in</h1><p>Use your pharmacy administrator account.</p>
@include('auth.status')
<form method="post" data-busy="Signing in…">@csrf
<label>Email address<input name="email" type="email" autocomplete="username" value="{{old('email')}}" required></label>
<label for="loginPassword">Password</label><div class="reveal" x-data="{shown:false}"><input id="loginPassword" type="password" :type="shown?'text':'password'" name="password" autocomplete="current-password" required>
<button type="button" @click="shown=!shown" :aria-label="shown?'Hide password':'Show password'"><span x-show="!shown"><i data-lucide="eye"></i></span><span x-cloak x-show="shown"><i data-lucide="eye-off"></i></span></button></div>
<button type="submit">Sign in <i data-lucide="arrow-right"></i></button>
</form><a href="/"><i data-lucide="arrow-left"></i>Back to pharmacy</a>
<footer class="creator">Made by <a href="https://mayankdeveloper.site" target="_blank" rel="noopener noreferrer">Mayank Singh</a></footer>
</div></section></div>
@endsection
