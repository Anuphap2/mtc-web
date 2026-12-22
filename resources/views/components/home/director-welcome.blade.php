@php
    $director = \App\Models\DirectorMessage::first();
@endphp

@if($director)
<section class="wrap-site welcome-note">
    <img loading="lazy" decoding="async"
         src="{{ $director->image ? asset('storage/'.$director->image) : asset('images/images.jpg') }}"
         width="192" height="192" alt="{{ $director->name }}">
    <div>
        <h2 class="block-title">สารจากผู้อำนวยการ</h2>
        <blockquote>{{ $director->message }}</blockquote>
        <p>{{ $director->name }}</p>
        <p>{{ $director->position }}</p>
    </div>
</section>
@endif
