@php
    $link = route('post.show',$post);
    $photo = $post->image_path ? Storage::url($post->image_path) : asset('images/logo.png');
    $photo = url($photo);
    $summary = Str::limit(Str::squish(html_entity_decode(strip_tags($post->content ?? ''))), 160) ?: $post->title;
    $schema = [
        '@context'=>'https://schema.org', '@type'=>'NewsArticle','headline'=>$post->title,
        'datePublished'=>$post->created_at?->toIso8601String(), 'dateModified'=>$post->updated_at?->toIso8601String(),
        'mainEntityOfPage'=>$link, 'image'=>[$photo], 'description'=>$summary,
        'author'=>['@type'=>'Organization','name'=>'วิทยาลัยเทคนิคแม่สอด','url'=>route('home')],
    ];
@endphp
<x-public-layout article :heading="$post->title.' | วิทยาลัยเทคนิคแม่สอด'" :description="$summary" :photo="$photo">
    @push('styles')
        <link rel="canonical" href="{{ $link }}">
        <script type="application/ld+json">{!! \Illuminate\Support\Js::encode($schema, JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush
    <div id="reading-meter"></div>
    <article class="reader">
        <nav class="crumb"><a href="{{ route('home') }}">หน้าแรก</a> / <a href="{{ route('posts.index') }}">ข่าวสาร</a>
            @if($post->category) / <a href="{{ route('category.show', $post->category) }}">{{ $post->category->name }}</a>@endif
        </nav>
        <h1>{{ $post->title }}</h1>
        <div class="sharing">
            <span>เผยแพร่ <x-thai-date :date="$post->created_at"/></span>
            <a target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($link) }}">Facebook</a>
            <a target="_blank" rel="noopener" href="https://social-plugins.line.me/lineit/share?url={{ rawurlencode($link) }}">LINE</a>
            <button type="button" data-copy="{{ $link }}" aria-live="polite">คัดลอกลิงก์</button>
        </div>
        @if($post->pdf_path)
            <section class="attachment">
                <a class="site-button" download href="{{ Storage::url($post->pdf_path) }}">ดาวน์โหลด PDF @if($bytes) · {{ $bytes >= 1048576 ? number_format($bytes / 1048576, 1).' MB' : ceil($bytes / 1024).' KB' }} @endif</a>
                <details>
                    <summary>เปิดอ่าน PDF ในหน้านี้</summary>
                    <iframe title="เอกสารแนบ" data-pdf="{{ Storage::url($post->pdf_path) }}"></iframe>
                    <a target="_blank" rel="noopener" href="{{ Storage::url($post->pdf_path) }}">เปิดไฟล์ในแท็บใหม่ ↗</a>
                </details>
            </section>
        @endif
        @if($post->image_path)
            <button class="zoom-cover" aria-label="ขยายภาพข่าว"><img src="{{ $photo }}" alt="{{ $post->title }}" fetchpriority="high"></button>
        @endif
        <div class="article-copy">{!! $post->content !!}</div>
        <a class="go-category" href="{{ $post->category ? route('category.show',$post->category) : route('posts.index') }}">← กลับไปยัง{{ $post->category?->name ?? 'ข่าวทั้งหมด' }}</a>
    </article>
    <dialog class="zoom-box"><button data-dismiss aria-label="ปิดรูปภาพ">×</button><img alt=""></dialog>
    @if($relatedPosts->isNotEmpty())
        <section class="wrap-site"><h2 class="block-title">เรื่องอื่นในหมวดนี้</h2>
            <div class="story-grid">
                @foreach($relatedPosts as $story)
                    @include('components.post-card')
                @endforeach
            </div>
        </section>
    @endif
</x-public-layout>
