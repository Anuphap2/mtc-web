@php
    $panelStory = $heroStory ?? $activities->first();
@endphp
<aside class="hero-promo" aria-label="เนื้อหาแนะนำ">
    @if($heroPanel === 'director' && $director)
        <article class="hero-promo-card hero-promo-director">
            <div class="hero-promo-profile">
                <img src="{{ $director->image ? asset('storage/'.$director->image) : asset('images/images.jpg') }}" alt="{{ $director->name }}">
                <div class="hero-promo-meta">
                    <span class="hero-promo-role">ผู้อำนวยการ</span>
                    <strong class="hero-promo-name">{{ $director->name }}</strong>
                    @if($director->position)<small class="hero-promo-position">{{ $director->position }}</small>@endif
                </div>
            </div>
            @if(filled($director->message))
                <p class="hero-promo-message">{{ $director->message }}</p>
            @endif
        </article>
    @elseif($heroPanel === 'news' && $panelStory)
        <a class="hero-promo-card hero-promo-story" href="{{ route('post.show', $panelStory) }}">
            <strong>ข่าวแนะนำ</strong>
            @if($panelStory->image_path)<img src="{{ asset('storage/'.$panelStory->image_path) }}" alt="">@endif
            <span>{{ $panelStory->title }}</span>
            <small>อ่านข่าว ↗</small>
        </a>
    @elseif($heroPanel === 'courses' && count($departments))
        <a class="hero-promo-card hero-promo-list" href="#home-courses">
            <strong>สาขาวิชาที่เปิดสอน</strong>
            @foreach(array_slice($departments, 0, 3) as $department)
                <span>{{ $department['name'] }}</span>
            @endforeach
            <small>ดูสาขาวิชาทั้งหมด ↗</small>
        </a>
    @elseif($heroPanel === 'shortcuts')
        <a class="hero-promo-card hero-promo-list" href="#home-services">
            <strong>บริการด่วน</strong>
            <span>สมัครเรียน · EDR · อีเมล · V-COP</span>
            <small>ดูบริการทั้งหมด ↗</small>
        </a>
    @elseif($heroPanel === 'social')
        <a class="hero-promo-card hero-promo-list" href="https://www.facebook.com/Mtcpr619" target="_blank" rel="noopener">
            <strong>กิจกรรม Facebook</strong>
            @if($activities->isNotEmpty())<span>{{ $activities->first()->title }}</span>@else<span>ติดตามข่าวสารและกิจกรรมของวิทยาลัย</span>@endif
            <small>เปิดเพจ Facebook ↗</small>
        </a>
    @elseif($heroPanel === 'film')
        <a class="hero-promo-card hero-promo-list" href="#college-film">
            <strong>รู้จักเทคนิคแม่สอด</strong>
            <span>วิดีโอแนะนำวิทยาลัย</span>
            <small>ดูวิดีโอ ↗</small>
        </a>
    @elseif($heroPanel === 'lessons')
        <a class="hero-promo-card hero-promo-list" href="#home-lessons">
            <strong>บทเรียนจากครู</strong>
            <span>วิดีโอความรู้และการสอนจากครูผู้เชี่ยวชาญ</span>
            <small>ดูบทเรียน ↗</small>
        </a>
    @endif
</aside>
