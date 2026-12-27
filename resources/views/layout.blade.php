<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'PharmaComply' }}</title>
<link rel="stylesheet" href="/app.css">
<script defer src="/icons.js"></script><script defer src="/alpine.js"></script>
@yield('meta')
</head>
<body x-data="{}">
@hasSection('pageLandmarks')
@yield('content')
@else
<main>@yield('content')</main>
@endif
<script>
document.addEventListener('DOMContentLoaded',()=>lucide.createIcons());
document.addEventListener('submit',event=>{
 if(event.defaultPrevented)return;
 const form=event.target;
 if(form.getAttribute('aria-busy')==='true'){event.preventDefault();return}
 form.setAttribute('aria-busy','true');
 if(!event.submitter)return;
 event.submitter.disabled=true;
 event.submitter.textContent=form.dataset.busy||'Searching…';
});
window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
</script></body></html>
