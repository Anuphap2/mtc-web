<header class="site-head bg-white sticky top-0 z-50 border-b border-gray-200"
        x-data="{ mobileOpen: false }" :class="{ 'panel-open': mobileOpen }" @keydown.escape="mobileOpen = false">
    <div class="site-bar">
            {{-- Logo --}}
            <a href="{{ route('home') }}" class="flex items-center space-x-3">
                <img class="h-14 w-auto" src="{{ asset('images/logo.webp') }}" alt="Logo MTC" loading="lazy">
                <span class="font-semibold text-lg text-tech-slate-dark">วิทยาลัยเทคนิคแม่สอด</span>
            </a>

            {{-- Desktop Navigation --}}
            <nav class="site-links" aria-label="เมนูหลัก">
                @isset($public_menus)
                    @foreach ($public_menus as $menu)
                        @if ($menu->children->isEmpty())
                            {{-- [ปรับปรุง] 2. เพิ่มเงื่อนไข Active State (ไฮไลท์เมนูปัจจุบัน) --}}
                            <a href="{{ \App\Support\PublicLink::resolve($menu->url) }}"
                                class="px-4 py-2 text-sm font-medium rounded-lg transition
                                {{ request()->is(ltrim($menu->url, '/'))
                                    ? 'bg-tech-green/10 text-tech-green-dark font-semibold'
                                    : 'text-gray-600 hover:bg-tech-slate-light hover:text-tech-green-dark' }}">
                                <span @if($menu->id === -1) data-draft @endif>{{ $menu->name }}</span>
                            </a>
                        @else
                            {{-- [ปรับปรุง] 3. เช็ค Active State สำหรับ Dropdown (ถ้ามีเมนูลูก active) --}}
                            @php
                                $isDropdownActive = $menu->children->contains(
                                    fn($child) => request()->is(ltrim($child->url, '/')),
                                );
                            @endphp
                            <div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape="open = false">
                                <button @click="open = !open" :aria-expanded="open"
                                    class="flex items-center px-4 py-2 text-sm font-medium rounded-lg transition
                                    {{ $isDropdownActive
                                        ? 'bg-tech-green/10 text-tech-green-dark font-semibold'
                                        : 'text-gray-600 hover:bg-tech-slate-light hover:text-tech-green-dark' }}">
                                    <span @if($menu->id === -1) data-draft @endif>{{ $menu->name }}</span>
                                    <svg class="w-4 h-4 ml-1" fill="currentColor" viewBox="0 0 20 20"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path fill-rule="evenodd"
                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                            clip-rule="evenodd"></path>
                                    </svg>
                                </button>
                                <div x-show="open" x-transition:enter="transition ease-out duration-100"
                                    x-transition:enter-start="transform opacity-0 scale-95"
                                    x-transition:enter-end="transform opacity-100 scale-100"
                                    x-transition:leave="transition ease-in duration-75"
                                    x-transition:leave-start="transform opacity-100 scale-100"
                                    x-transition:leave-end="transform opacity-0 scale-95"
                                    class="site-drop absolute left-0 mt-2 w-56 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-40 origin-top-left"
                                    style="display: none;">
                                    <div class="py-1">
                                        @include('components.menu-children', ['items' => $menu->children, 'rootMenu' => $menu])
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                @else
                    <a href="{{ route('home') }}"
                        class="px-4 py-2 text-sm font-medium text-gray-600 rounded-lg
                        hover:bg-tech-slate-light hover:text-tech-green-dark transition">หน้าหลัก</a>
                @endisset
            </nav>

            {{-- [ปรับปรุง] 4. เพิ่มปุ่ม Hamburger สำหรับ Mobile --}}
            @if(isset($public_menus) && !request()->routeIs('admin.menus.preview'))
                <button type="button" class="find-open" aria-label="ค้นหาในเว็บไซต์" aria-haspopup="dialog">
                    <svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                </button>
            @endif
            <div class="site-more">
                <button aria-label="เปิดเมนูทั้งหมด" x-ref="more" :aria-expanded="mobileOpen" @click="mobileOpen = true; $nextTick(() => $refs.closeMenu.focus())"
                    class="text-gray-600 hover:text-tech-green-dark p-2 rounded-md">
                    <span>เพิ่มเติม</span>
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16m-7 6h7"></path>
                    </svg>
                </button>
            </div>

    </div>

    {{-- [ปรับปรุง] 5. เพิ่มแผงเมนูสำหรับ Mobile (Fullscreen) --}}
    <div x-show="mobileOpen" x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 transform -translate-x-full"
        x-transition:enter-end="opacity-100 transform translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 transform translate-x-0"
        x-transition:leave-end="opacity-0 transform -translate-x-full"
        class="fixed inset-0 z-[100] bg-white p-6 site-panel" style="display: none;">

        {{-- Mobile Menu Header (Logo + Close Button) --}}
        <div class="flex justify-between items-center mb-8">
            <a href="{{ route('home') }}" class="flex items-center space-x-3">
                <img class="h-12 w-auto" src="{{ asset('images/logo.png') }}" alt="Logo MTC">
                <span class="font-semibold text-base text-tech-slate-dark">วิทยาลัยเทคนิคแม่สอด</span>
            </a>
            <button x-ref="closeMenu" @click="mobileOpen = false; $refs.more.focus()" class="text-gray-500 hover:text-tech-green-dark p-2">
                <span class="sr-only">ปิดเมนู</span>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                    xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        {{-- Mobile Menu Links --}}
        <nav class="flex flex-col space-y-2">
            @isset($public_menus)
                @foreach ($public_menus as $menu)
                    @if ($menu->children->isEmpty())
                        <a href="{{ \App\Support\PublicLink::resolve($menu->url) }}"
                            class="block px-4 py-3 text-base rounded-lg
                            {{ request()->is(ltrim($menu->url, '/'))
                                ? 'bg-tech-green/10 text-tech-green-dark font-semibold'
                                : 'text-gray-700 hover:bg-tech-slate-light' }}">
                            <span @if($menu->id === -1) data-draft @endif>{{ $menu->name }}</span>
                        </a>
                    @else
                        <div x-data="{ open: false }">
                            <button @click="open = !open" :aria-expanded="open"
                                class="flex justify-between items-center w-full px-4 py-3 text-base text-left rounded-lg text-gray-700 hover:bg-tech-slate-light">
                                <span><span @if($menu->id === -1) data-draft @endif>{{ $menu->name }}</span></span>
                                <svg class="w-5 h-5 transition-transform" :class="{ 'rotate-180': open }"
                                    fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                        clip-rule="evenodd"></path>
                                </svg>
                            </button>
                            <div x-show="open" x-transition
                                class="mt-2 space-y-1 pl-6 border-l-2 border-tech-green/50 ml-4">
                                @include('components.menu-children', ['items' => $menu->children, 'rootMenu' => $menu])
                            </div>
                        </div>
                    @endif
                @endforeach
            @endisset
        </nav>
    </div>
</header>
<script>
    (() => {
        const bar = document.querySelector('.site-bar');
        const nav = bar.querySelector('.site-links');
        const more = bar.querySelector('.site-more');
        function fit() {
            const items = Array.from(nav.children);
            more.hidden = false;
            items.forEach(item => item.hidden = false);
            const available = nav.clientWidth;
            const widths = items.map(item => item.getBoundingClientRect().width);
            const total = widths.reduce((a, b) => a + b, 0);
            if (total <= available + more.offsetWidth + 10) {
                more.hidden = true;
            } else {
                let used = 0;
                items.forEach((item, i) => {
                    used += widths[i];
                    item.hidden = used > available;
                });
            }
            items.forEach(item => {
                const panel = item.querySelector('.site-drop');
                if (panel && !item.hidden) {
                    panel.style.left = Math.min(0, innerWidth - 248 - item.getBoundingClientRect().left) + 'px';
                }
            });
        }
        window.fitMenu = fit;
        const observer = new ResizeObserver(fit);
        observer.observe(bar);
        new MutationObserver(fit).observe(nav, { childList: true });
        observer.observe(bar.firstElementChild);
        document.fonts.ready.then(fit);
        fit();
    })();
</script>
