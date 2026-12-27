<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Price list</title>
<style>
body{font:10pt "DejaVu Sans";color:#123e34}h1{font-size:17pt}table{width:100%;border-collapse:collapse;table-layout:fixed}th,td{text-align:left;padding:7px 5px;border-bottom:1px solid #dce8e5;word-wrap:break-word;font-size:9pt}th{background:#e1f2ec}tr{page-break-inside:avoid}thead{display:table-header-group}
</style></head><body>
<h1>{{$name}} · Price list #{{$id}}</h1>
<p>Published {{$published}} · INR per pack · {{$rows->count()}} results</p>
@if(filled($filters['group']??null)||filled($filters['q']??null))<p>Filtered list · {{$filters['group']??'All categories'}} · {{$filters['q']??''}}</p>@endif
@include('compliance.table')
</body></html>
