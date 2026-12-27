<section class="published">
<div class="catalogue-head">
    <div><span class="eyebrow">{{$profile->name}} · Edition #{{$id}}</span>
    <h1>{{$stock?'Weekly stock':'Price list'}}</h1></div>
    <div class="pub-actions">
        <button class="see" onclick="window.print()"><i data-lucide="printer"></i>Print</button>
        @unless($stock)<a class="btn" href="{{url('/price-list.pdf').($filters?'?'.http_build_query($filters):'')}}"><i data-lucide="download"></i>Download PDF</a>@endunless
    </div>
</div>
<p>Published {{$published}} · Captured {{$captured}}</p>
@if($id!==$current)<div class="note">Historical edition <a href="/weekly-stock">See latest stock →</a></div>@endif
<form class="pub-actions" method="get">
<label>Medicine<input name="q" type="search" maxlength="120" placeholder="Search medicines" value="{{$filters['q']??''}}"></label>
@if(!$stock)
<label>Category<select name="group"><option value="">All categories</option>
@foreach($groups as $group)<option @selected(($filters['group']??'')===$group)>{{$group}}</option>@endforeach
</select></label>
@elseif($history->count()>1)
<label>Stock edition<select name="edition">@foreach($history as $old)<option value="{{$old->id}}" @selected($old->id===$id)>#{{$old->id}} · {{App\Services\Compliance::time($old->published_at)}}</option>@endforeach</select></label>
@endif
<button class="btn">Search</button><a class="see" href="/{{$page}}">Reset</a>
</form>
@if($rows->isEmpty())
<div class="nothing"><h2>No matching medicines</h2><p>Clear your search or contact the pharmacy.</p></div>
@else
<p>{{$rows->count()}} {{Str::plural('medicine',$rows->count())}} · {{$stock?'Availability at capture time':'Prices in INR per pack'}}</p>
@include('compliance.table')
@endif
<p class="note">Confirm current prices and availability directly with the pharmacy.</p>
</section>
