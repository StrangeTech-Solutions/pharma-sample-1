<svg class="shop" viewBox="0 0 500 360" fill="none" aria-hidden="true">
<defs>
 <linearGradient id="glass" x2="1" y2="1"><stop stop-color="#d5f8f2"/><stop offset="1" stop-color="#7fccc0"/></linearGradient>
 <linearGradient id="wall" x2="0" y2="1"><stop stop-color="#c6e6d6"/><stop offset=".45" stop-color="#fffff4"/></linearGradient>
</defs>
<circle cx="265" cy="187" r="157" fill="#c7e9da"/>
<circle cx="362" cy="67" r="35" fill="#ffda8c"/>
<path d="M14 254V168H37V132H96V105H137V261M354 243V117H390V90H455V163H488V280" fill="#afdacb"/>
<path fill="#fff" d="M45 88a18 18 0 0 1 18-18 26 26 0 0 1 50 5 14 14 0 0 1 20 13zm331 10a17 17 0 0 1 18-17 20 20 0 0 1 38-3 20 20 0 0 1 26 20z"/>
<g stroke="#47796b" stroke-width="2.5" stroke-linecap="round"><path d="M140 43q6-2 12 5 4-8 12-9m-7 22q5-1 9 4 2-6 9-7"/></g>
<path d="M10 322Q10 235 85 246Q99 199 168 241L338 260Q369 200 429 230Q492 227 493 322" fill="#89cdb4"/>
<ellipse cx="255" cy="326" rx="221" ry="12" fill="#468f7630"/>
<g stroke="#26775e" stroke-width="4"><path d="M58 320V170M36 218l22 22 23-23M443 317V175m-28 40 28 23 24-29"/></g>
<g fill="#4ab18b"><ellipse cx="58" cy="185" rx="37" ry="65"/><ellipse cx="443" cy="174" rx="38" ry="71"/></g>
<path stroke="#248562" stroke-width="4" d="M58 260v-91m-22 25 22 22 23-24M443 259V147m-23 39 23 26 21-32"/>
<path fill="#fffdf2" d="M104 119h292v201H104z"/><path fill="#267e67" d="M100 300h300v21H100z"/>
<rect x="96" y="90" width="308" height="50" rx="9" fill="#104d41"/>
<path fill="#164c44" d="M100 131h300v13H100z"/>
<circle cx="250" cy="94" r="48" fill="#f8fff1" stroke="#104d41" stroke-width="7"/>
<path d="M250 65v58m-29-29h58" stroke="#12a476" stroke-width="18"/>
<path fill="url(#wall)" d="M105 166h290v121H105z"/>
<g stroke="#185e52" stroke-width="6" fill="url(#glass)">
<path d="M121 194h81v88h-81zM298 194h81v88h-81zM218 194h64v126h-64z"/></g>
@foreach([125,302] as $x)
<g transform="translate({{$x}} 0)"><path d="M0 243h74M0 271h74" stroke="#508879" stroke-width="5"/>
@foreach([0,1,2,3] as $j)<rect x="{{5+$j*17}}" y="{{219+$j%2*6}}" width="12" height="{{21-$j%2*6}}" rx="3" fill="{{$j%2?'#ffd47c':'#fffcf2'}}"/><rect x="{{5+$j*17}}" y="252" width="12" height="16" rx="2" fill="{{$j%2?'#25836b':'#f8fff1'}}"/>@endforeach
<path d="M6 266l42-66M25 266l42-66" stroke="white" opacity=".35" stroke-width="8"/></g>
@endforeach
<path d="M222 297h56" stroke="#155c4c" stroke-width="6"/><path stroke="#104d41" stroke-width="5" stroke-linecap="round" d="M268 244v23"/>
@for($j=0;$j<10;$j++)<path d="M{{90+32*$j}} 178L{{103+29.4*$j}} 136h29.4L{{122+32*$j}} 178Z" fill="{{$j%2?'#289975':'#fffde6'}}"/>@endfor
@for($j=0;$j<10;$j++)<path d="M{{90+$j*32}} 177h32v3a16 14 0 0 1-32 0Z" fill="{{$j%2?'#197956':'#fff3ce'}}"/>@endfor
<path d="M72 323h353" stroke="#306958" stroke-width="5" stroke-linecap="round"/>
<path d="M336 328q-25-29-1-36 9-40 36-9 28-9 25 43" fill="#318663"/>
<path d="M74 317q-22-38 10-32 12-34 32-10 42-19 29 42" fill="#72c292"/>
<g fill="#fce3ae"><circle cx="101" cy="295" r="4"/><circle cx="123" cy="307" r="4"/><circle cx="87" cy="306" r="3"/><circle cx="368" cy="303" r="4"/><circle cx="349" cy="298" r="3"/></g>
<path d="M209 322h82l13 9H196z" fill="#a2ccba"/>

</svg>
