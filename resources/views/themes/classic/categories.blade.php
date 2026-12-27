<div class="catalogue-head">
    @if($article)<h2>Browse by category</h2>@else<h1>Medicine categories</h1>@endif
    <a class="see" href="/medicines">All medicines <i data-lucide="arrow-right"></i></a>
</div>
@if($categories->isNotEmpty())
    <nav class="category-links" aria-label="Medicine categories">
        @foreach($categories as $group)
            <a href="/medicines?category_id={{$group->id}}">
                <i data-lucide="layers"></i>
                <span>{{$group->name}}<br><small>{{$group->medicine_count}} {{Str::plural('medicine', $group->medicine_count)}}</small></span>
                <i data-lucide="arrow-up-right"></i>
            </a>
        @endforeach
    </nav>
@else
    <div class="nothing"><i data-lucide="layers"></i><h2>No published categories yet</h2><a href="/contact">Contact the pharmacy</a></div>
@endif
