<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{$heading}} · PharmaComply documentation</title><link rel="stylesheet" href="/app.css">
</head><body class="pc">
<header class="pc-header"><div class="pc-wrap">@include('product.brand')<a class="pc-guide-back" href="/docs/start">← Overview</a></div></header>
<main class="pc-doc">
@if($document==='license')<h1>MIT license</h1>@endif
{!! $html !!}
<a class="pc-button" href="/docs/start">Back to documentation</a>
</main></body></html>
