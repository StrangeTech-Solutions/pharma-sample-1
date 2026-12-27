@if($size)
<a href="/downloads/{{$archive}}" class="pc-button" download><svg class="lucide" aria-hidden="true"><use href="#pc-download"/></svg>{{$label}}</a>
@else
<a class="pc-button" href="/docs/installation">Installation guide</a>
@endif
