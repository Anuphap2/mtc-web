@props(['featuredPosts', 'welcome','courses','heroPanel'=>'none','director'=>null,'heroStory'=>null,'departments'=>[],'activities'=>collect()])
@if($featuredPosts->isNotEmpty())
    <section class="campus" aria-label="ภาพต้อนรับ" x-data="{ current: 0 }">
        @foreach ($featuredPosts as $featured)
            <img src="{{ $featured->image_path ? Storage::url($featured->image_path) : asset('images/banner.jpg') }}"
                 alt="" fetchpriority="{{ $loop->first ? 'high' : 'low' }}"
                 loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                 @if(!$loop->first) x-cloak @endif
                 x-show="current === {{ $loop->index }}" x-transition.opacity.duration.400ms>
        @endforeach
        <div class="campus-inner">
            @if(filled($welcome))
                <div class="hero-welcome">
                    <p>ยินดีต้อนรับสู่</p>
                    <h1>{{ $welcome }}</h1>
                    <div class="hero-actions">
                        <a href="https://admission.dbtmaesod.com/" target="_blank" rel="noopener">สมัครเรียนออนไลน์ ↗</a>
                        @if($courses)<a href="#home-courses">สำรวจสาขาวิชา</a>@endif
                    </div>
                </div>
            @endif
            @if($heroPanel !== 'none')
                @include('components.home.hero-panel')
            @endif
            @if($featuredPosts->count() > 1)
                <div class="campus-nav">
                    <button type="button" aria-label="ภาพก่อนหน้า" @click="current = (current + {{ $featuredPosts->count()-1 }}) % {{ $featuredPosts->count() }}">‹</button>
                    <span aria-live="polite"><span x-text="current+1">1</span> / {{ $featuredPosts->count() }}</span>
                    <button type="button" aria-label="ภาพถัดไป" @click="current = (current+1) % {{ $featuredPosts->count() }}">›</button>
                </div>
            @endif
        </div>
    </section>
@endif
