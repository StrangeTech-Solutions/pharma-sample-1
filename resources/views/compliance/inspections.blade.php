<form class="panel gridform" method="post" enctype="multipart/form-data" data-busy="Uploading…">@csrf
<div class="wide"><h2>Private document</h2><p>PDF only · 4 MiB maximum. Upload only trusted PDFs. PharmaComply does not scan for active content or malware. Scan files separately before opening.</p></div>
<label>Inspection date<input type="date" name="inspected_on" max="{{today()->toDateString()}}" required></label>
<label>Document type<select name="kind">@foreach(App\Http\Controllers\ComplianceAdmin::TYPES as $type)<option>{{$type}}</option>@endforeach</select></label>
<label>Follow-up<select name="status">@foreach(App\Http\Controllers\ComplianceAdmin::FOLLOW as $status)<option>{{$status}}</option>@endforeach</select></label>
<label>PDF file<input type="file" name="document" accept="application/pdf" required></label>
<label class="wide">Notes<textarea name="notes" maxlength="3000">{{old('notes')}}</textarea></label>
<div class="wide"><button>Upload privately</button></div>
</form>
<section class="panel"><h2>Document history</h2>
@forelse($documents as $doc)
<details class="foot"><summary>{{$doc->inspected_on}} · {{$doc->kind}} #{{$doc->id}} · {{$doc->status}}</summary>
<a class="btn outline" href="/admin/inspections/{{$doc->id}}">Download PDF</a>
<form action="/admin/inspections/{{$doc->id}}" method="post">@csrf
<label>Notes<textarea name="notes" maxlength="3000">{{$doc->notes}}</textarea></label>
<label>Follow-up<select name="status">@foreach(App\Http\Controllers\ComplianceAdmin::FOLLOW as $status)<option @selected($status===$doc->status)>{{$status}}</option>@endforeach</select></label>
<button>Update follow-up</button> <a href="/admin/compliance-history?q=inspection%20%23{{$doc->id}}">View changes</a>
</form></details>
@empty<p>No inspection records filed.</p>@endforelse
{{$documents->links()}}</section>
