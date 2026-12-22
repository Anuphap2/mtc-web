@php
    $compact = $compact ?? false;
    $priority = $priority ?? false;
    $original = $story->image_path ? Storage::url($story->image_path) : asset('images/nopic.webp');
    $date = $story->created_at;
@endphp
<a href="{{ route('post.show', $story) }}" class="story-link {{ $compact ? 'small-story' : '' }}">
    <div class="image-shell">
        <img src="{{ $original }}" alt="" decoding="async"
            @if($priority)
                fetchpriority="high"
            @else
                loading="lazy"
                @if($story->image_path && function_exists('imagewebp'))
                    @php($version = \App\Support\Thumbnail::version($story))
                    srcset="{{ route('site.thumb', [$story->id, 360, $version]) }} 360w, {{ route('site.thumb', [$story->id, 720, $version]) }} 720w, {{ $original }} 1200w"
                    sizes="{{ $compact ? '120px' : '(max-width: 760px) 90vw, (max-width: 1050px) 45vw, 410px' }}"
                @endif
            @endif>
    </div>
    <div>
        <div class="story-info">
            @if($date)
                <time datetime="{{ $date->toDateString() }}">{{ $date->locale('th')->translatedFormat('j M') }} {{ $date->year + 543 }}</time>
                @if($date->between(now()->subDays(7),now()))<b>ใหม่</b>@endif
            @endif
            @if($story->pdf_path)<b class="file-label">PDF</b>@endif
        </div>
        <h3>{{ $story->title }}</h3>
    </div>
</a>
