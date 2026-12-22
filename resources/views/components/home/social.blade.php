@props(['activities'])
@php
    $photos = $activities->filter(fn ($post) => filled($post->image_path))->take(3)->values();
    $page = 'https://www.facebook.com/Mtcpr619';
@endphp
<section class="campus-social" aria-labelledby="social-heading" x-data="{ feed: false }">
    <div class="social-inner">
        <div class="social-intro">
            <div class="social-id">
                <svg viewBox="0 0 32 32" width="26" height="26" aria-hidden="true">
                    <circle cx="16" cy="16" r="16" fill="#1877f2"/>
                    <path fill="white" d="M18.5 32V20h4l.7-4.6h-4.7v-3c0-1.4.7-2.4 2.6-2.4h2.3V6a25 25 0 0 0-3.6-.3c-3.8 0-6.3 2.3-6.3 6.5v3.2h-4V20h4v12z"/>
                </svg>
                Facebook · PRMTC
            </div>
            <h2 id="social-heading">ติดตามรั้วเทคนิคแม่สอด</h2>
            <p>ภาพกิจกรรม ผลงานนักศึกษา และข่าวประชาสัมพันธ์จากวิทยาลัยเทคนิคแม่สอด</p>
            <div class="social-links">
                <a href="{{ $page }}" target="_blank" rel="noopener">เปิดเพจ Facebook ↗</a>
                <a href="{{ $page }}/videos" target="_blank" rel="noopener">
                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M7 4v16l13-8z"/></svg>
                    วิดีโอกิจกรรม
                </a>
            </div>
            <button type="button" aria-controls="college-feed" :aria-expanded="feed" @click="feed = !feed"
                    x-text="feed ? 'กลับไปดูภาพกิจกรรม' : 'ดูโพสต์ Facebook ที่นี่'"></button>
        </div>
        <div class="social-media" id="college-feed">
            <div x-show="!feed" class="campus-photos photos-{{ $photos->count() }}">
                @forelse($photos as $photo)
                    <a href="{{ route('post.show', $photo) }}" aria-label="{{ $photo->title }}">
                        <img loading="lazy" src="{{ asset('storage/'.$photo->image_path) }}" alt="">
                        @if($loop->first)<span>{{ $photo->title }}</span>@endif
                    </a>
                @empty
                    <a href="{{ route('posts.index') }}"><img loading="lazy" src="{{ asset('images/banner.jpg') }}" alt="ข่าววิทยาลัย"><span>ดูข่าวทั้งหมด</span></a>
                @endforelse
            </div>
            <template x-if="feed">
                <div class="college-feed" x-data="{ width: 0 }"
                     x-init="new ResizeObserver(([entry]) => width = Math.min(500, Math.floor(entry.contentRect.width))).observe($el)">
                    <iframe title="โพสต์ Facebook ประชาสัมพันธ์ วิทยาลัยเทคนิคแม่สอด" height="480"
                            :width="width" :src="width ? 'https://www.facebook.com/plugins/page.php?href={{ rawurlencode($page) }}&tabs=timeline&small_header=true&hide_cover=true&show_facepile=false&height=480&width=' + width : 'about:blank'"></iframe>
                    <a href="{{ $page }}" target="_blank" rel="noopener">หากไม่เห็นโพสต์ เปิดบน Facebook ↗</a>
                </div>
            </template>
        </div>
    </div>
</section>
