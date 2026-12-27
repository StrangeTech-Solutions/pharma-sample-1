<details class="panel csvBox" @if($errors->has('csv'))open @endif>
<summary><i data-lucide="file-spreadsheet"></i>CSV import and export<i data-lucide="chevron-down"></i></summary>
<div class="split foot"><div><h2>Export {{$table}}</h2><p>All records, including those outside the current filters.</p></div>
<a class="btn outline" href="{{$base}}/csv"><i data-lucide="download"></i>Download CSV</a></div>
<form class="foot" id="csvUpload" method="post" action="{{$base}}/csv" enctype="multipart/form-data" data-busy="Importing…" data-confirm="Import these rows as new {{$table}}?" data-columns="{{implode(',',array_diff(array_keys($fields),['image']))}}" data-batch="{{$table==='batches'?1:0}}">@csrf
<h2>Import new {{$table}}</h2>
<p>Keep the exported column order. Upload a UTF-8 CSV up to 2 MB. Importing existing records may create duplicates.</p>
<label>Choose a file<input type="file" name="csv" accept=".csv,text/csv" required></label>
<p role="status" id="csvStatus">Choose a file to preview its first five rows.</p>
<div class="scroll" tabindex="0" aria-label="CSV preview"><table id="csvPreview"></table></div>
<button disabled>Import as new</button>
<div class="waiting" role="status">Checking and saving rows…<progress aria-label="Importing CSV"></progress></div>
</form></details>
<script>
(()=>{
const form=document.getElementById('csvUpload'), input=form.elements.csv;
const status=document.getElementById('csvStatus'), preview=document.getElementById('csvPreview'), submit=form.querySelector('button');
function readRecords(text){
 let cell='', row=[], quoted=false, afterQuote=false, count=0, size=0;
 const sample=[];
 function endRecord(){
   row.push(cell);cell='';afterQuote=false;
   if(!count){
    const cols=form.dataset.columns, header=row.join(',');
    if((header!==cols && !(form.dataset.batch==='1' && header===cols+',available')) || row.length!==header.split(',').length)
      throw Error('Incorrect header. Use the exported CSV column order.');
    size=row.length;
   }else if(row.length!==size)throw Error('Check the number of columns in data row '+count+'.');
   if(count<6) sample.push(row);
   count++;row=[];
 }
 for(let i=0;i<text.length;i++){
   const ch=text[i];
   if(quoted){
    if(ch!=='"')cell+=ch;
    else if(text[i+1]==='"'){cell+='"';i++}
    else{quoted=false;afterQuote=true}
   }else if(ch===','){row.push(cell);cell='';afterQuote=false;if(row.length>32)throw Error('Too many columns.')}
   else if(ch==='\n'){endRecord()}
   else if(ch==='\r'&&text[i+1]==='\n'){continue}
   else if(afterQuote)throw Error('Unexpected character after a quoted field.');
   else if(ch==='"'&&!cell)quoted=true;
   else cell+=ch;
 }
 if(quoted)throw Error('A quoted field is unfinished.');
 if(row.length||cell||afterQuote)endRecord();
 if(count<2)throw Error('Include a header and at least one data row.');
 return {count:count-1,sample};
}
input.addEventListener('change',async()=>{
 const file=input.files[0];
 submit.disabled=true;preview.replaceChildren();status.className='';
 if(!file){status.textContent='Choose a file to preview.';return}
 status.textContent='Reading file…';
 try{
  if(file.size>2097152)throw Error('Choose a CSV file of 2 MB or less.');
  const bytes=await file.arrayBuffer();
  if(input.files[0]!==file)return;
  const text=new TextDecoder('utf-8',{fatal:true,ignoreBOM:true}).decode(bytes);
  if(text.startsWith('\uFEFF'))throw Error('Save as UTF-8 CSV without a byte order mark.');
  const {count,sample}=readRecords(text);
  sample.forEach((row,index)=>{
   const tr=preview.insertRow();
   for(const value of row){
    const td=document.createElement(index?'td':'th');
    td.textContent=value.length>100?value.slice(0,100)+'…':value;
    tr.append(td);
   }
  });
  status.textContent=count+' data '+(count===1?'row':'rows')+' · Showing '+Math.min(5,count)+'. Values are validated on import.';
  submit.disabled=false;
 }catch(e){status.textContent=e.message;status.className='problem'}
});
})();
</script>
