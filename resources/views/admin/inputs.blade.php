@foreach($fields as $key=>[$type,$required])
@php
$val=old($key,$edit->$key??null);
$label=$labels[$key]??ucfirst(str_replace('_',' ',$key));
$file=in_array($type,['image','file']);
@endphp
<div class="control {{$type==='text'?'wide':''}} {{$type==='bool'?'tick':''}}">
<label for="f-{{$key}}">{{$label}} {{$required?'*':''}}</label>
@if($type==='bool')
<input type="hidden" name="{{$key}}" value="0"><input id="f-{{$key}}" type="checkbox" name="{{$key}}" value="1" @checked($val)>
@elseif($type==='text')
<textarea id="f-{{$key}}" name="{{$key}}" rows="5" @required($required)>{{$val}}</textarea>
@elseif(in_array($type,['categories','medicines'])||App\Models\Entry::options($type))
<select id="f-{{$key}}" name="{{$key}}" @required($required)><option value="">Select…</option>
@if(in_array($type,['categories','medicines']))
@foreach(App\Models\Entry::rows($type)->orderBy('name')->get() as $option)<option value="{{$option->id}}" @selected($option->id==$val)>{{$option->name}} #{{$option->id}}</option>@endforeach
@else
@foreach(App\Models\Entry::options($type) as $option)<option @selected($val===$option) value="{{$option}}">{{$type==='design'?config("themes.$option.title"):$option}}</option>@endforeach
@endif
</select>
@elseif($file)
<input id="f-{{$key}}" type="file" name="{{$key}}" @required($required&&!$val) accept="{{$type==='image'?'image/jpeg,image/png,image/webp':'application/pdf'}}">
<p>{{$type==='image'?'JPG, PNG or WebP · 2 MB max':'PDF · 4 MB max'}} @if($val && isset($edit->id))<a href="/asset/{{$table}}/{{$edit->id}}/{{$key}}">Current file ↗</a>@endif</p>
@else
<input id="f-{{$key}}" @readonly($key==='slug' && isset($edit->id)) name="{{$key}}" type="{{match($type){'date','url'=>$type,'int','money'=>'number',default=>$key==='email'?'email':'text'} }}" value="{{$val}}" @if($type==='money') step="0.01" min="0" max="999999.99" @endif @required($required)>
@endif
@error($key)<small id="error-{{$key}}" x-init="() => { const input=document.getElementById('f-{{$key}}');input.setAttribute('aria-invalid','true');input.setAttribute('aria-describedby',$el.id) }" class="field-error">{{$message}}</small>@enderror
</div>
@endforeach
