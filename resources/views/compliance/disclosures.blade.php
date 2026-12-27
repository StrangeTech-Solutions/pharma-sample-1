<section class="panel">
<div class="split"><h2>Public profile review</h2><a href="/admin/profile">Edit profile →</a></div>
<p>Review visibility here. Use the corresponding record’s visibility controls to publish or withdraw it.</p>
@foreach([[$profile->name,true],[$profile->owner,$profile->show_owner],[$profile->address.', '.$profile->district.', '.$profile->state.' '.$profile->pin,$profile->show_address],[$profile->phone.' · '.$profile->email,$profile->show_contact],[$config->pharmacy_type??'Type pending',$config->show_type]] as [$value,$visible])
<div class="split foot">{{$value}}<span class="tag {{$visible?'teal':'blue'}}">{{$visible?'Public':'Private'}}</span></div>
@endforeach
</section>
<section class="panel">
<div class="split"><h2>Licence holders</h2><a href="/admin/licences">Manage licences →</a></div>
<p>Verify the holder against the licence. The owner and internal record name are not used as substitutes.</p>
@forelse($licences as $l)
<form class="foot" action="/admin/disclosures/{{$l->id}}" method="post" data-confirm="Save this licence holder and visibility?">@csrf
<div class="split"><a href="/admin/licences/{{$l->id}}">{{$l->type}} · {{$l->number}}</a><span>{{$l->visible?'Visible':'Private'}} · {{$l->expires}}</span></div>
<label>Licence holder<input name="holder" maxlength="255" value="{{$l->holder}}"></label>
<label class="tick"><input type="checkbox" name="show_holder" value="1" @checked($l->show_holder)> Publish holder when licence is visible</label>
<button>Save disclosure</button></form>
@empty<p>No licences recorded.</p>@endforelse
</section>
<section class="panel"><div class="split"><h2>Pharmacists</h2><a href="/admin/pharmacists">Manage team →</a></div>
@forelse($team as $person)
<a class="split foot" href="/admin/pharmacists/{{$person->id}}"><span>{{$person->name}} · {{$person->registration}}</span><span>{{$person->photo?'Photo recorded':'Photo missing'}} · {{$person->visible?'Public':'Private'}}</span></a>
@empty<p>No pharmacists recorded.</p>@endforelse
</section>
<div class="actions foot"><a class="btn outline" href="/drug-licences">View public licences</a><a class="btn outline" href="/pharmacists">View public team</a></div>
