@props(['id', 'title'])
<div class="w-full h-full relative" x-data="{ playing: false }">
    <button type="button" class="w-full h-full relative" x-show="!playing"
            aria-label="เล่นวิดีโอ YouTube {{ $title }}" @click="playing = true">
        <img class="w-full h-full object-cover" loading="lazy" decoding="async"
             src="https://i.ytimg.com/vi/{{ $id }}/hqdefault.jpg" alt="">
        <svg aria-hidden="true" viewBox="0 0 68 48" width="56" height="40" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%)">
            <rect width="68" height="48" rx="12" fill="#d51919"/>
            <path d="M28 14L46 24L28 34Z" fill="white"/>
        </svg>
    </button>
    <template x-if="playing">
        <iframe class="w-full h-full" title="{{ $title }}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen
                src="https://www.youtube.com/embed/{{ $id }}?autoplay=1"></iframe>
    </template>
</div>
