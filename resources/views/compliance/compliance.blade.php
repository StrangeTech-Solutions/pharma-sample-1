@php($tasks=collect($checks)->filter(fn($c)=>!in_array($c[1],['Complete','Not applicable'])))
<div class="metrics">
@foreach([['Pending reviews',$tasks->count(),'list-checks','blue','#review'],['Licence alerts',$alerts->count(),'calendar-clock','amber','/admin/licences'],['Open follow-ups',$pending,'file-clock','rose','/admin/inspections'],['Pharmacists',$team->count(),'users','teal','/admin/pharmacists']] as [$title,$count,$icon,$color,$link])
<a href="{{$link}}" class="panel metric {{$color}}"><span class="stamp"><i data-lucide="{{$icon}}"></i></span><span>{{$title}}<strong>{{$count}}</strong></span></a>
@endforeach
</div>
<div class="columns wideleft">
<section class="panel" id="review"><h2>Disclosure checklist</h2><p>These checks cover all records. Review intentional exclusions separately. Status does not certify legal compliance.</p>
@foreach($checks as [$title,$state,$link])
<a href="/admin/{{$link}}" class="split foot"><b>{{$title}}</b><span class="tag {{$state==='Complete'?'teal':($state==='Not applicable'?'blue':'amber')}}">{{$state}}</span></a>
@endforeach
</section>
<div class="profile-stack">
<section class="panel"><h2>Publications</h2>
@foreach(['stock'=>'Weekly stock','price'=>'Price list'] as $k=>$title)
<div class="foot"><div class="split"><a href="/admin/{{App\Services\Compliance::PATHS[$k]}}">{{$title}} →</a>@if($config->{$k.'_public'}&&$config->{$k.'_id'})<a href="/{{App\Services\Compliance::PATHS[$k]}}">Live ↗</a>@else<span>Private</span>@endif</div>
<p>{{App\Services\Compliance::time($last[$k]??null)}}</p></div>
@endforeach
@if($due)<p class="foot">Stock publication reminder due. Review the latest inventory.</p>@endif
</section>
<section class="panel"><h2>Licence dates</h2><p>Expired or due within 60 days</p>
@forelse($alerts as $lic)<a class="split foot" href="/admin/licences/{{$lic->id}}">{{$lic->number}} <span>{{$lic->expires}}</span></a>@empty<p class="foot">No upcoming expiries.</p>@endforelse
</section>
<section class="panel"><h2>Legal verification</h2><p>Confirm the current UP FSDA direction and its scope with your Drug Inspector. The original clauses remain unverified.</p><a href="/docs/regulatory">Review source mapping →</a></section>
</div></div>
