@php
$stock=$kind==='stock';
$current=$config->{$kind.'_id'};
$visible=$config->{$kind.'_public'};
$columns=App\Services\Compliance::columns($config);
@endphp
<section class="panel">
<div class="split"><h2>{{$stock?'Stock disclosure':'Price disclosure'}}</h2>
@if($current && $visible)<a href="/{{$section}}">View live edition #{{$current}} →</a>@else<span class="tag amber">No live edition</span>@endif
</div>
<p>Each publication replaces the live edition and preserves earlier versions. For corrections, create a new draft from current records.</p>
@if($stock)<p>Quantity display {{$config->quantities?'enabled':'off'}} · Public history {{$config->stock_history?'enabled':'off'}} · Reminder {{$config->reminder_days?'every '.$config->reminder_days.' days':'off'}}</p>
@else<p>Approved columns · {{strtoupper(implode(', ',$columns))?:'None selected'}} · <a href="/admin/pricing">Manage prices</a></p>@endif
</section>
@if($edition)
<section class="panel">
<div class="split"><h2>{{$edition->published_at?'Publication':'Private preview'}} #{{$edition->id}}</h2><a href="/admin/{{$section}}">New draft →</a></div>
<p>Captured {{App\Services\Compliance::time($edition->created_at)}} · User #{{$edition->created_by}}</p>
@if($edition->published_at)<p>Published {{App\Services\Compliance::time($edition->published_at)}} · User #{{$edition->published_by}}</p>@endif
<p>Original snapshot values. The public view also applies current visibility restrictions.</p>
@php($previewFields = array_unique(array_merge(array_keys($items->first()),$items->contains(fn($i)=>isset($i['quantity']))?['quantity']:[])))
<div class="scroll" tabindex="0"><table><thead><tr>
@foreach($previewFields as $key)@if($key!=='id')<th>{{strtoupper($key)}}</th>@endif @endforeach
</tr></thead><tbody>
@foreach($items as $item)<tr>@foreach($previewFields as $key)@if($key!=='id')<td>{{$item[$key]??'—'}}</td>@endif @endforeach</tr>@endforeach
</tbody></table></div>
@if(!$edition->published_at && $edition->generation===$config->generation && $edition->previous_id===$current)
<form class="foot" action="/admin/publications/{{$kind}}/{{$edition->id}}" method="post" data-confirm="Publish this snapshot on the public website?">@csrf
@if($visible)<button>Publish edition</button>@else<p>Enable this public page in Settings to publish.</p>@endif
</form>
@endif
</section>
@else
<form class="panel" action="/admin/publications/{{$kind}}" method="post" x-data="{search:''}" @submit="const choices={}; $el.querySelectorAll('[data-pick]').forEach(el=>{if(el.type!=='checkbox'||el.checked)choices[el.dataset.pick]=el.value; el.disabled=true}); $refs.picks.value=JSON.stringify(choices)" data-busy="Capturing…">@csrf
<h2>Review medicines</h2>
<p>{{$stock?'Auto uses unexpired stock. Not Listed displays the name and status only. Not Available for Public Disclosure omits the entire row.':'Select medicines with a value for every approved price column.'}}</p>
<label>Find in list<input type="search" x-model="search" placeholder="Filter names without changing selections"></label>
<div class="actions foot">
@foreach([true,false] as $select)
<button class="outline" type="button" @click="(() => { for (const e of $el.form.querySelectorAll('[data-pick]')) { if (e.offsetWidth) { e.{{$stock?'value':'checked'}} = @js($stock ? ($select ? 'auto' : 'Not Available for Public Disclosure') : $select) } } })()">{{$select?'Select':'Exclude'}} matching</button>
@endforeach
</div>
@forelse($items as $item)
<label class="split foot stock-row" x-show="$el.firstElementChild.textContent.toLowerCase().includes(search.toLowerCase())">
<span>{{$item->name}} · #{{$item->id}}<small>
@if($stock){{$item->batches_sum_available??0}} units available
@else @foreach($columns as $key) {{strtoupper($key)}} {{$item->$key??'missing'}} @endforeach @endif
</small></span>
@if($stock)
<select data-pick="{{$item->id}}" name="selection[{{$item->id}}]"><option value="auto">Auto · {{$item->batches_sum_available?'In Stock':'Out of Stock'}}</option>
@foreach(App\Services\Compliance::STATUSES as $status)<option>{{$status}}</option>@endforeach</select>
@else<span class="tick"><input data-pick="{{$item->id}}" type="checkbox" name="selection[{{$item->id}}]" value="1" @checked(count($columns)&&collect($columns)->every(fn($key)=>$item->$key!==null))> Include</span>@endif
</label>
@empty<p class="foot">No active, visible medicines.</p>@endforelse
<input type="hidden" name="picks" x-ref="picks">
<input type="hidden" name="complete" value="1">
<div class="foot"><button @disabled($items->isEmpty()||(!$stock&&!$columns))>Create draft &amp; preview</button></div>
</form>
@endif
<section class="panel"><h2>Edition history</h2>
@forelse($versions as $version)
<a class="split foot" href="/admin/{{$section}}?edition={{$version->id}}">
<span>#{{$version->id}} · {{$version->published_at?'Published':'Draft'}} · {{App\Services\Compliance::time($version->published_at??$version->created_at)}} · User #{{$version->published_by??$version->created_by}}</span>
<span>{{$current===$version->id&&$visible?'Live':'Review'}} →</span></a>
@empty<p>No snapshots yet.</p>@endforelse
{{$versions->links()}}</section>
