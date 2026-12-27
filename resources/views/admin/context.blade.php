<?php

$groups=[
 'Workspace'=>[''=>['Dashboard','layout-dashboard'],'medicines'=>['Medicines','pill'],'categories'=>['Categories','layers'],'batches'=>['Inventory & batches','boxes'],'alerts'=>['Expiry & low stock','calendar-clock'],'transactions'=>['Stock transactions','arrow-left-right']],
 'Pharmacy'=>['profile'=>['Pharmacy profile','store'],'licences'=>['Drug licences','file-check'],'pharmacists'=>['Pharmacists','users']],
 'Website'=>['website'=>['Website settings','globe'],'theme'=>['Website theme','palette'],'pages'=>['Pages','files'],'media'=>['Media','image'],'seo'=>['SEO settings','search'],'qr'=>['QR posters','qr-code']],
 'Administration'=>['backups'=>['Backups','database'],'activity'=>['Audit log','history'],'system'=>['System settings','settings'],'account'=>['My account','user-round']]
];
$nav=array_merge(...array_values($groups));
$key=request()->segment(2)??'';
[$heading,$symbol]=$nav[$key];
$store=App\Models\Entry::rows('profile')->value('name');
