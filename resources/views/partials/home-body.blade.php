@include('partials.home-hero')
@php
    $promotedPart = !empty($heroPanelMove) && ($heroPanel ?? 'none') !== 'none' ? $heroPanel : null;
@endphp
@foreach(($sectionOrder ?? \App\Support\HomeNews::defaults()['sectionOrder']) as $part)
    @if(!in_array($part, $hiddenSections ?? [], true) && $part !== $promotedPart)
        @include('partials.home-sections.'.$part)
    @endif
@endforeach
