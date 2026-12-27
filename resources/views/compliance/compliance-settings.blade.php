<form method="post" class="panel" data-confirm="Apply these disclosure settings to public pages?" x-data="{type: @js(old('pharmacy_type',$config->pharmacy_type??''))}">
@csrf
<h2>Pharmacy type</h2><p>One pharmacy per installation. Changing type preserves inventory and history. Changes to type or price columns require a new price publication.</p>
<div class="columns">
<label>Pharmacy type<select name="pharmacy_type" x-model="type" required><option value="">Choose type</option><option value="retail">Retail Pharmacy</option><option value="hospital">Hospital Pharmacy</option></select></label>
<label>Stock reminder interval in days<input type="number" min="1" max="365" placeholder="Blank turns reminders off" name="reminder_days" value="{{old('reminder_days',$config->reminder_days)}}"></label>
</div>
@foreach(['Public identity'=>['show_type'=>'Show pharmacy type alongside licence details'],'Weekly stock'=>['stock_public'=>'Enable published weekly stock','stock_history'=>'Allow access to previous published stock editions','quantities'=>'Allow captured stock quantities to be displayed'],'Price list'=>['price_public'=>'Enable the published price list','show_mrp'=>'MRP · Maximum retail price']] as $title=>$flags)
<h2 class="foot">{{$title}}</h2>
@foreach($flags as $flag=>$label)
<label class="tick"><input type="checkbox" name="{{$flag}}" value="1" @checked($config->$flag)> {{$label}}</label>
@endforeach
@endforeach
<div x-show="type==='hospital'" x-cloak>
<h2 class="foot">Hospital pricing · Pending legal verification</h2>
<p>Confirm applicability with your Drug Inspector before opting in. Internal purchase cost stays private.</p>
@foreach(['show_ptr'=>'PTR · Price to retailer','show_ptc'=>'PTC · Price to consumer'] as $flag=>$label)
<label class="tick"><input type="checkbox" name="{{$flag}}" value="1" :disabled="type!=='hospital'" @checked($config->$flag)> {{$label}}</label>
@endforeach
</div>
<p class="foot">Retail mode excludes PTR and PTC. Quantities and history are optional. Re-enabling visibility can show earlier publications again. Review every draft before publishing.</p>
<button>Save settings</button>
</form>
