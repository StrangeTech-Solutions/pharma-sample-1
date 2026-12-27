@foreach($fields as $key=>[$type,$required])
<label>{{['name'=>'Pharmacy name','owner'=>'Owner name','pin'=>'PIN code','number'=>'Licence number','expires'=>'Expiry date','type'=>'Licence type','database'=>'Database name','username'=>'Database username','phone'=>'Contact number'][$key]??ucfirst($key)}} {{$required?'*':''}}
@if($type==='image')
<input type="file" name="{{$key}}" @error($key) aria-invalid="true" aria-describedby="error-{{$key}}" @enderror accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP · 2 MB max</small>
@else
<input name="{{$key}}" @error($key) aria-invalid="true" aria-describedby="error-{{$key}}" @enderror type="{{match($type){'date','password'=>$type,'int'=>'number',default=>$key==='email'?'email':'text'} }}" value="{{$type==='password'?'':old($key,$edit->$key??null)}}" @required($required) @if($key==='port') min="1" max="65535" @endif @if($type==='password') autocomplete="off" @endif>
@endif
@error($key)<span id="error-{{$key}}" class="fail">{{$message}}</span>@enderror
</label>
@endforeach
