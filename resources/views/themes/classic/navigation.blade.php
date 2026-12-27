<header class="public-header" x-data="{show:false}" @keydown.escape.window="if(show){show=false;$refs.navigation.focus()}" @click.outside="show=false" @resize.window="if(innerWidth>1350)show=false">
    <div class="wrap mast">
        @include('themes.classic.identity')
        <button class="menu" x-ref="navigation" aria-label="Navigation" aria-controls="public-nav" :aria-expanded="show" @click="show=!show">
            <span x-show="!show"><i data-lucide="menu"></i></span>
            <span x-cloak x-show="show"><i data-lucide="x"></i></span>
        </button>
        <nav id="public-nav" :class="{expanded:show}" @click="show=false" aria-label="Main">
            <a href="/" @if($page==='home') aria-current="page" @endif>Home</a>
            <a href="/medicines" @if(($page==='medicines'&&!$category)||$medicine) aria-current="page" @endif>Medicines</a>
            @if($categories->isNotEmpty())
                <a href="/categories" @if($page==='categories'||($page==='medicines'&&$category)) aria-current="page" @endif>Categories</a>
            @endif
            @if($publicPrice)<a href="/price-list" @if($page==='price-list') aria-current="page" @endif>Price List</a>@endif
            @if($publicStock)<a href="/weekly-stock" @if($page==='weekly-stock') aria-current="page" @endif>Weekly Stock</a>@endif
            @if($team->isNotEmpty())
                <a href="/pharmacists" @if($page==='pharmacists') aria-current="page" @endif>Pharmacists</a>
            @endif
            <a href="/drug-licences" @if($page==='drug-licences') aria-current="page" @endif>Drug Licences</a>
            <a href="/about" @if($page==='about') aria-current="page" @endif>About Us</a>
            <a class="search-access" href="/medicines#medicine-search" aria-label="Search medicines"><i data-lucide="search"></i><span>Search medicines</span></a>
            <a href="/contact" @if($page==='contact') aria-current="page" @endif>Contact <i data-lucide="arrow-up-right"></i></a>
        </nav>
    </div>
</header>
