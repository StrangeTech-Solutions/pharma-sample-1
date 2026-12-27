@if(session('notice'))<div class="callout success" role="status"><i data-lucide="circle-check"></i>{{session('notice')}}</div>@endif
@if($errors->any())<div class="callout failure" role="alert" tabindex="-1" x-init="$el.focus()"><i data-lucide="circle-alert"></i><div>@foreach($errors->all() as $err)<div>{{$err}}</div>@endforeach</div></div>@endif
