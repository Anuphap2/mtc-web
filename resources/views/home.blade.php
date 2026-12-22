<x-public-layout>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('home-extras.css') }}?v=home-11">
    @endpush

    @if(!empty($previewNews))
        <div class="bg-tech-slate-dark text-white text-center py-3">ตัวอย่างหน้าแรก · ยังไม่ได้บันทึก</div>
    @elseif($popup = \App\Support\HomePopup::visible())
        <dialog class="announcement" aria-label="ประกาศจากวิทยาลัย" x-data="{ ...@js($popup) }"
                x-init="$el.showModal()" @click.self="$el.close()">
            @include('components.popup-card')
        </dialog>
    @endif

    @isset($publicBody)
        {!! $publicBody !!}
    @else
        @include('partials.home-body')
    @endisset
</x-public-layout>
