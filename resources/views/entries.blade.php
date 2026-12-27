@php require resource_path('views/admin/context.blade.php'); @endphp
@extends('admin.shell')
@section('content')
@php
$names=['medicines'=>'medicine','categories'=>'category','licences'=>'licence','pharmacists'=>'pharmacist','media'=>'image','pages'=>'page','batches'=>'batch'];
$noun=$names[$table]??'record';
$base="/admin/$table";
$columns=match($table){
 'medicines'=>['name','brand','category_id','manufacturer','mrp','active','visible'],
 'batches'=>['number','medicine_id','expires','available','mrp'],
 'pharmacists'=>['name','registration','qualification','valid_until','visible'],
 'licences'=>['number','name','type','expires','status','visible'],
 default=>array_keys($fields)
};
$labels=['category_id'=>'Category','medicine_id'=>'Medicine','batch_id'=>'Batch','mrp'=>'MRP','cost'=>'Purchase price','number'=>$table==='batches'?'Batch number':'Licence number','name'=>$table==='licences'?'Licence record name':'Name','available'=>'Units','purchased'=>'Purchase quantity','prescription'=>'Prescription class','threshold'=>'Low-stock threshold','public_url'=>'Public URL','pin'=>'PIN code','issued'=>'Issue date','expires'=>'Expiry date'];
@endphp
<div class="lead"><div><h1>{{$single||!$edit?$heading:($edit->exists?($table==='batches'?'Batch details':'Edit '.$noun):'New '.$noun)}}</h1>
<p>@if($edit){{$edit->exists?($edit->name??$edit->number??$edit->slug??$store):'Fields marked * are required.'}}@else{{number_format($rows->total())}} {{Str::plural('record',$rows->total())}} · Newest first @endif</p></div>
@if(!$single && !$readonly)<a class="btn {{$edit?'outline':''}}" href="{{$base}}{{$edit?'':'/new'}}"><i data-lucide="{{$edit?'arrow-left':'plus'}}"></i>{{$edit?'Back to list':'Add '.$noun}}</a>@endif</div>
@if($edit)
@if($table==='batches' && $edit->exists)
<div class="columns"><section class="panel"><h2>Batch {{$edit->number}}</h2><dl>
@foreach($fields as $k=>$spec)<div class="split foot"><dt>{{$labels[$k]??ucfirst($k)}}</dt><dd>{{$k==='medicine_id'?App\Models\Entry::rows('medicines')->find($edit->$k)?->name:$edit->$k}}</dd></div>@endforeach
</dl></section>
<form class="panel" action="/admin/adjust/{{$edit->id}}" method="post">@csrf<h2>Adjust stock</h2><p>{{$edit->available}} units on hand</p><label>Quantity change<input type="number" placeholder="e.g. -5 or 10" name="change" required value="{{old('change')}}"></label><p>Enter a negative quantity to reduce stock.</p><label>Reason<input name="reason" required value="{{old('reason')}}"></label><button>Adjust stock</button></form></div>
@else
@if($table==='medicines'&&$edit->exists)<div class="panel split"><b>{{$edit->stock()}} units in unexpired batches</b><a href="/admin/batches/new">Receive stock →</a></div>@endif
<form class="panel gridform" method="post" @if(in_array($table,['profile','licences','pharmacists','website'])) data-confirm="Apply these details and visibility settings to the website?" @endif action="{{$base}}{{$edit->exists?'/'.$edit->id:''}}" enctype="multipart/form-data">@csrf
<div class="wide sectionTitle"><i data-lucide="{{$symbol}}"></i><h2>{{$single?$heading:ucfirst($noun).' information'}}</h2></div>
@if($table==='licences')<p class="wide">Record name is an internal label. Review the separate public holder in <a href="/admin/disclosures">Disclosures</a>.</p>@endif
@if($table==='medicines')<p class="wide">Manage separate PTR and PTC values in <a href="/admin/pricing">Pricing</a>.</p>@endif
@include('admin.inputs')
<div class="wide foot actions"><button><i data-lucide="check"></i>Save changes</button><a href="{{$single?'/admin':$base}}" class="btn outline">Cancel</a></div></form>
@if(!$single && $edit->exists && !($table==='pages' && in_array($edit->slug,['about','contact','privacy','terms','disclaimer'])))
<form class="split panel" method="post" data-confirm="Delete this {{$noun}}?">@csrf @method('delete')<p>Remove this {{$noun}} from your records.</p><button class="danger"><i data-lucide="trash-2"></i>Delete</button></form>
@endif
@endif
@else
@if(in_array($table,['medicines','batches']))@include('admin.csv')@endif
<section class="panel records">
<form class="filters"><label>Search<input type="search" name="q" placeholder="Search {{$table}}…" value="{{request('q')}}"></label>
@if($table==='medicines')<label>Manufacturer<input name="manufacturer" placeholder="Exact name" value="{{request('manufacturer')}}"></label><label>Category @include('category')</label>@endif
<button><i data-lucide="search"></i>Search</button>@if(request()->hasAny(['q','manufacturer','category_id']))<a class="btn outline" href="{{$base}}">Reset</a>@endif</form>
@if($rows->isNotEmpty())
@php
$refs=[];
foreach(['medicine_id'=>'medicines','batch_id'=>'batches','category_id'=>'categories'] as $fk=>$target){
 if(in_array($fk,$columns))$refs[$fk]=App\Models\Entry::rows($target)->whereKey($rows->pluck($fk))->pluck($fk==='batch_id'?'number':'name','id');
}
@endphp
<div class="scroll" role="region" tabindex="0" aria-label="{{$heading}} table"><table role="table"><thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">ID</th>@foreach($columns as $k)<th role="columnheader" scope="col">{{$labels[$k]??ucfirst(str_replace('_',' ',$k))}}</th>@endforeach<th role="columnheader" scope="col">Updated</th>@unless($readonly)<th role="columnheader" scope="col">Actions</th>@endunless</tr></thead>
<tbody role="rowgroup">@foreach($rows as $row)<tr role="row"><td role="cell" data-label="ID">@if(!$readonly)<a href="{{$base}}/{{$row->id}}">#{{$row->id}}</a>@else #{{$row->id}} @endif</td>
@foreach($columns as $k)
@php($type=$fields[$k][0]??'int')
<td role="cell" data-label="{{$labels[$k]??ucfirst(str_replace('_',' ',$k))}}">@if($loop->first&&!$readonly)<a href="{{$base}}/{{$row->id}}">{{$row->$k}}</a>
@if($table==='medicines')@php($qty=$row->stock())<div><span class="tag {{$qty?($qty<=$settings->threshold?'amber':'teal'):'rose'}}">{{$qty}} · {{$qty?($qty<=$settings->threshold?'Low':'Available'):'Out'}}</span></div>@endif
@elseif(isset($refs[$k]))<a href="/admin/{{$type}}/{{$row->$k}}">{{$refs[$k][$row->$k]??'—'}} #{{$row->$k}}</a>
@elseif(in_array($type,['file','image'])&&$row->$k)<a href="/asset/{{$table}}/{{$row->id}}/{{$k}}">View file</a>
@elseif($type==='bool')<span class="tag {{$row->$k?'teal':'neutral'}}">{{$row->$k?'Yes':'No'}}</span>
@elseif($type==='money'&&$row->$k!==null)₹{{number_format($row->$k,2)}}
@elseif($k==='expires')<span class="tag {{$row->$k<=today()->toDateString()?'rose':($row->$k<=today()->addDays(60)->toDateString()?'amber':'teal')}}">{{$row->$k<=today()->toDateString()?'Expired · ':''}}{{$row->$k}}</span>
@elseif($type==='text'&&strlen($row->$k??'')>90)<details><summary>{{Str::limit($row->$k,65)}}</summary>{{$row->$k}}</details>
@else{{$row->$k??'—'}}@endif</td>
@endforeach
<td role="cell" data-label="Updated">{{$row->updated_at?->format('d M Y, H:i')}}</td>
@unless($readonly)
<td role="cell" class="row-actions">
<details @keydown.escape="$el.open=false;$el.querySelector('summary').focus()" @click.outside="$el.open=false">
    <summary aria-label="Actions for record {{$row->id}}"><i data-lucide="ellipsis"></i></summary>
    <a href="{{$base}}/{{$row->id}}">{{$table==='batches'?'View and adjust':'Edit record'}}</a>
    @if($table==='medicines')<a href="/admin/batches/new">Receive stock</a>@endif
    @if($table==='batches')<a href="/admin/medicines/{{$row->medicine_id}}">View medicine</a>@endif
    @if($table==='pages')<a href="/{{$row->slug}}">View page</a>@endif
</details>
</td>
@endunless
</tr>@endforeach</tbody></table></div>
<div class="pager">{{$rows->links()}}</div>
@else<div class="empty"><i data-lucide="{{$symbol}}"></i><b>No records found</b><p>{{request()->hasAny(['q','category_id','manufacturer'])?'Try a different search or reset the filters.':($readonly?'New activity will appear here.':'Add your first '.$noun.' to get started.')}}</p></div>@endif
</section>
@endif
@endsection
