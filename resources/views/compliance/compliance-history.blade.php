<section class="panel"><h2>Administrative activity</h2><p>Read-only history. Expand an event to review the recorded changes.</p>
<form class="filters"><label>Event or record<input type="search" name="q" value="{{request('q')}}"></label><button>Search</button></form>
@forelse($events as $event)
<details class="foot"><summary>{{$event->event}} · {{$event->record}} · User #{{$event->user_id}} · {{App\Services\Compliance::time($event->created_at)}}</summary>
<pre>{{json_encode(json_decode($event->details),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)}}</pre></details>
@empty<p>No matching events.</p>@endforelse
{{$events->links()}}</section>
