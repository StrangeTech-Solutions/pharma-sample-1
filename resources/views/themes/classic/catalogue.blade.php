@if($page==='medicines')
<div class="catalogue-head"><h1>Medicine catalogue</h1>
<form class="finder" role="search" action="/medicines"><i data-lucide="search"></i><input id="medicine-search" type="search" name="q" aria-label="Search medicines" placeholder="Search medicines" value="{{$search}}">
@if($category)<input type="hidden" name="category_id" value="{{$category->id}}">@endif<button>Search</button></form></div>
@endif
@if(!$medicine&&$categories->isNotEmpty())
@if($page==='home')
<div id="categories" class="sectionline" tabindex="-1"><h2>Browse by category</h2><a class="see" href="/medicines">All medicines <i data-lucide="arrow-right"></i></a></div>
<nav class="category-links" aria-label="Medicine categories">
    @foreach($categories->sortBy('name') as $cat)
    <a href="/medicines?category_id={{$cat->id}}"><i data-lucide="layers"></i>{{$cat->name}}<i data-lucide="arrow-up-right"></i></a>
    @endforeach
</nav>
@else
<nav class="choices" aria-label="Medicine categories">
<a href="/medicines{{($search!==''?'?'.http_build_query(['q'=>$search]):'')}}" @if(!$category)aria-current="page"@endif>All categories</a>
@foreach($categories as $cat)<a href="/medicines?{{http_build_query(['category_id'=>$cat->id,'q'=>$search?:null])}}" @if($cat->id===$category?->id)aria-current="page"@endif>{{$cat->name}}</a>@endforeach</nav>
@endif
@endif
@if($page!=='home' || $items->isNotEmpty())
@if($page==='home')
<div class="sectionline"><h2>Featured medicines</h2><a class="see" href="/medicines">View catalogue <i data-lucide="arrow-right"></i></a></div>
@elseif(!$medicine)
<div class="sectionline"><h2>{{$category?->name??($search!==''?'Search results':'All medicines')}}</h2><span role="status">{{$items->total()}} {{Str::plural('result',$items->total())}}</span></div>
@endif
<div class="{{$medicine?'one':'public-grid'}}">
@forelse($medicine?[$medicine]:$items as $m)
@include('themes.classic.medicine')
@empty
<div class="nothing"><i data-lucide="search"></i><h3>{{$search!==''?'No matches for “'.$search.'”':'No medicines listed here yet'}}</h3>
@if($page==='medicines'&&($search!==''||request()->filled('category_id')))<a class="see" href="/medicines">Clear all filters →</a>@elseif($page==="home")<a href="/medicines" class="see">Browse the catalogue →</a>@else<a href="/contact" class="see">Contact pharmacy →</a>@endif</div>
@endforelse
</div>
@if($page==='medicines')<div class="catalogue-pages">{{$items->links()}}</div>@endif
@if($medicine)
    @php($related=$items->getCollection()->where('category_id',$medicine->category_id)->where('id','!=',$medicine->id)->take(3))
    @if($related->isNotEmpty())
        <section class="blockarea">
            <h2>In the same category</h2>
            <div class="public-grid">
                @foreach($related as $other)
                    @include('themes.classic.medicine',['m'=>$other,'medicine'=>null])
                @endforeach
            </div>
        </section>
    @endif
@endif
<div class="note"><i data-lucide="info"></i>For information only. Prescription medicines require a valid prescription. Contact the pharmacy to confirm availability.</div>
@endif
