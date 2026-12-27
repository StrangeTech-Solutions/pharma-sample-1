@php($target='/medicines/'.$m->id.'/'.(Str::slug($m->name)?:'item'))
<article class="product">
@if(!$medicine)<a class="open-item" href="{{$target}}" aria-label="View {{$m->name}}"></a>@endif
<div class="picture">@if($m->image)<img src="/asset/medicines/{{$m->id}}/image" alt="{{$m->name}}" width="400" height="400" loading="{{$medicine?'eager':'lazy'}}">@else<i data-lucide="pill"></i>@endif</div>
<div class="product-body">
@if($site->availability)
@if($m->stock())<span class="available">In stock</span>@else<span class="unavailable">Unavailable</span>@endif
@endif
@if($medicine)
    @if($group=$categories->firstWhere('id',$m->category_id))
        <a class="category-ref" href="/medicines?category_id={{$group->id}}"><i data-lucide="layers"></i>{{$group->name}}</a>
    @endif
    <h1>{{$m->name}}</h1>@else<h3>{{$m->name}} <i data-lucide="arrow-up-right"></i></h3>@endif
@if($m->brand||$m->generic||$m->manufacturer)<p>{{implode(' · ',array_filter([$m->brand,$m->generic,$m->manufacturer]))}}</p>@endif
@if(!$medicine && ($m->dosage_form||$m->strength))<p>{{$m->dosage_form}} {{$m->strength}}</p>@endif
<p class="line"><i data-lucide="clipboard-list"></i>{{$m->prescription}}</p>
@if($medicine)
@if($m->description)<p class="description">{{$m->description}}</p>@endif
@if($m->composition||$m->dosage_form||$m->strength)
<dl>@foreach(['composition','dosage_form','strength'] as $field)@if($m->$field)<dt>{{Str::headline($field)}}</dt><dd>{{$m->$field}}</dd>@endif @endforeach</dl>
@endif
@endif
@if($site->prices&&$m->mrp!==null)<strong>MRP ₹{{number_format($m->mrp,2)}}</strong>@endif
<p class="fresh">Updated {{$m->updated_at->format('j M Y')}}</p>
@if($medicine)<a href="/contact" class="btn">Contact pharmacy <i data-lucide="arrow-right"></i></a>@endif
</div></article>
