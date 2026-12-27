@php
$labels=$stock?['name'=>'Medicine','status'=>'Status']:['name'=>'Medicine','generic'=>'Generic','brand'=>'Brand','manufacturer'=>'Manufacturer','category'=>'Category'];
if($quantity)$labels['quantity']='Units';
foreach($columns as $column)$labels[$column]=strtoupper($column);
@endphp
<table>
<thead><tr>@foreach($labels as $label)<th scope="col">{{$label}}</th>@endforeach</tr></thead>
<tbody>
@foreach($rows as $row)
<tr>@foreach($labels as $key=>$label)
<td data-label="{{$label}}">@if($key==='status')<span class="{{$row['status']==='In Stock'?'available':'unavailable'}}">{{$row['status']}}</span>@else{{$row[$key]??'—'}}@endif</td>
@endforeach</tr>
@endforeach
</tbody>
</table>
