<dialog id="site-search" class="site-dialog" aria-labelledby="find-title">
    <form action="{{ route('posts.index') }}" role="search">
        <div class="section-head"><h2 id="find-title">ค้นหาในเว็บไซต์</h2><button type="button" data-dismiss aria-label="ปิดการค้นหา">×</button></div>
        <div class="find-line">
            <input autofocus name="q" type="search" maxlength="100" required placeholder="ค้นหาข่าว เอกสาร สาขาวิชา หรือเมนู" aria-label="คำค้น" autocomplete="off">
            <button class="site-button">ค้นหา</button>
        </div>
        <div id="matches" data-url="{{ route('site.search') }}" aria-live="polite"></div>
    </form>
</dialog>
<nav class="mobile-dock" aria-label="ทางลัดมือถือ">
    @foreach([
        ['หน้าแรก',route('home'),'M3 11 12 3l9 8v10h-6v-7H9v7H3z'],
        ['ข่าว',route('posts.index'),'M4 4h16v16H4zM8 9h8M8 13h8M8 17h4'],
        ['สมัครเรียน','https://admission.dbtmaesod.com/','M2 8l10-5 10 5-10 5zM5 10v6q7 6 14 0v-6M22 8v9'],
        ['เมนู','#menu','M3 6h18M3 12h18M3 18h18']
    ] as [$name,$href,$icon])
        <a href="{{ $href }}" @if(url()->current()===$href) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
            {{ $name }}
        </a>
    @endforeach
</nav>
<button type="button" id="back-top" hidden aria-label="กลับด้านบน">↑</button>
