@props(['director' => null])
@php $director ??= \App\Models\DirectorMessage::first(); @endphp

@if($director)
<section class="wrap-site welcome-note" id="director-message">
    <div class="welcome-portrait">
        <img loading="lazy" decoding="async"
             src="{{ $director->image ? asset('storage/'.$director->image) : asset('images/images.jpg') }}"
             width="224" height="280" alt="{{ $director->name }}">
    </div>
    <div class="welcome-copy">
        <h2 class="block-title">สารจากผู้อำนวยการ</h2>
        <blockquote class="welcome-quote">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M9.5 11.2c1.4 0 2.5 1.1 2.5 2.5v3.8c0 1.4-1.1 2.5-2.5 2.5H5.7c-1.4 0-2.5-1.1-2.5-2.5v-5.3c0-3.9 2.5-6.9 6.3-8l.8 2c-2.2.7-3.6 2.3-3.9 4.5.3-.3.9-.5 1.6-.5h1.5Zm10 0c1.4 0 2.5 1.1 2.5 2.5v3.8c0 1.4-1.1 2.5-2.5 2.5h-3.8c-1.4 0-2.5-1.1-2.5-2.5v-5.3c0-3.9 2.5-6.9 6.3-8l.8 2c-2.2.7-3.6 2.3-3.9 4.5.3-.3.9-.5 1.6-.5h1.5Z"/>
            </svg>
            <p>{{ $director->message }}</p>
        </blockquote>
        <div class="welcome-signature">
            <p class="welcome-name">{{ $director->name }}</p>
            @if(filled($director->position))
                <p class="welcome-position">{{ $director->position }}</p>
            @endif
        </div>
    </div>
</section>
@endif
