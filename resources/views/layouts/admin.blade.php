<!DOCTYPE html>
<html lang="th" class="h-full font-kanit">

<head>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=mtc-1">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $attributes->get('title', 'หลังบ้าน') }} · เทคนิคแม่สอด</title>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @if(request()->routeIs('admin.posts.create', 'admin.posts.edit'))
        <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
        <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('admin.css') }}?v=home-3">
    <script defer src="{{ asset('admin.js') }}?v=home-3"></script>
    @stack('styles')
</head>
<body class="console" x-data="{ drawer:false }" @keydown.escape.window="drawer=false">
    @php
        $sidebarMenu = [
            [
                'title' => 'ภาพรวม',
                'route' => 'dashboard',
                'icon' =>
                    'M3 10L12 3 21 10M5 9V21H10V14H14V21H19V9',
            ],
            [
                'title' => 'เมนูเว็บไซต์',
                'route' => 'admin.menus.index',
                'icon' => 'M4 6h16M4 12h16M4 18h16',
            ],
            [
                'title' => 'ประเภทข่าว',
                'route' => 'admin.categories.index',
                'icon' =>
                    'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
            ],
            [
                'title' => 'ข่าวสาร',
                'route' => 'admin.posts.index',
                'icon' =>
                    'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h7l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
            ],
            [
                'title' => 'จัดหน้าแรก',
                'route' => 'admin.home-news.edit',
                'icon' => 'M3 4h18v16H3zM3 11h18M14 11v9',
            ],
            [
                'title' => 'ป๊อปอัปหน้าแรก',
                'route' => 'admin.popup.edit',
                'icon' => 'M3 4h18v16H3zM3 9h18M16 13h-6v3h6z',
            ],
            [
                'title' => 'ผู้อำนวยการ',
                'route' => 'admin.director.edit',
                'icon' => 'M3 5H21V19H3ZM3 6L12 13L21 6',
            ],
            [
                'title' => 'ผู้ใช้งาน',
                'route' => 'admin.users.index',
                'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
            ],
        ];
    @endphp


    <button class="veil" x-cloak x-show="drawer" @click="drawer=false" aria-label="ปิดเมนู"></button>
    <aside class="rail" :class="{ shown:drawer }">
        <a class="brand" href="{{ route('admin.dashboard') }}">
            <img src="{{ asset('images/logo.webp') }}" alt="" width="46" height="46">
            <div>เทคนิคแม่สอด<small>ระบบจัดการเว็บไซต์</small></div>
        </a>
        <nav aria-label="เมนูผู้ดูแล">
            @foreach($sidebarMenu as $item)
                @php
                    $active = request()->routeIs(str_replace('.index', '.*', $item['route']))
                        || ($item['route'] === 'dashboard' && request()->routeIs('admin.dashboard'));
                @endphp
                <a href="{{ route($item['route']) }}" @if($active) aria-current="page" @endif>
                    <svg aria-hidden="true" width="21" height="21" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $item['icon'] }}"/>
                    </svg>
                    {{ $item['title'] }}
                </a>
            @endforeach
        </nav>
        <div class="identity">
            <span>{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <div><a href="{{ route('profile.edit') }}">{{ auth()->user()->name }} · บัญชีของฉัน</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button>ออกจากระบบ</button></form>
            </div>
        </div>
    </aside>
    <main>
        <div class="workspace">
            <header class="page-heading">
                <button class="open-nav" @click="drawer=true" aria-label="เปิดเมนู">☰</button>
                <h1>{{ $attributes->get('title', 'ระบบจัดการเว็บไซต์') }}</h1>
                <a href="{{ route('home') }}" target="_blank" rel="noopener">ดูเว็บไซต์ ↗</a>
            </header>
            @foreach(['success','error'] as $type)
                @if(session($type))
                    <div class="notice {{ $type }}" role="alert">{{ session($type) }}</div>
                @endif
            @endforeach
            @if($errors->any())
                <div class="notice error" role="alert">{{ $errors->first() }}</div>
            @endif
            {{ $slot }}
        </div>
    </main>
    @stack('scripts')
</body>
</html>
