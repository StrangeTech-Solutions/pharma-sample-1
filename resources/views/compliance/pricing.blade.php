<section class="panel">
<h2>Medicine prices · INR per pack</h2>
<p>PTR is price to retailer. PTC is price to consumer. Actual purchase costs are private batch records. MRP edits also affect the live catalogue when prices are enabled.</p>
<p>{{$config->pharmacy_type==='hospital'?'Hospital disclosure is opt-in and pending legal verification.':'PTR and PTC are private in retail or unconfigured mode.'}}</p>
<form class="filters"><label>Find medicine<input name="q" type="search" value="{{request('q')}}"></label><button>Search</button></form>
@forelse($items as $item)
<form class="foot money-row" action="/admin/pricing/{{$item->id}}" method="post">@csrf
<a href="/admin/medicines/{{$item->id}}">{{$item->name}}<p>{{$item->strength}} · #{{$item->id}}</p></a>
@foreach(['ptr','ptc','mrp'] as $key)
<label>{{strtoupper($key)}}<input type="number" step="0.01" min="0" max="999999.99" name="{{$key}}" value="{{$item->$key}}"></label>
@endforeach
<button aria-label="Save prices for {{$item->name}}">Save</button>
</form>
@empty<p>No matching medicines.</p>@endforelse
{{$items->links()}}</section>
