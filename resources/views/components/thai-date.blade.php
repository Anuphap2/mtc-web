@props(['date'])
@if($date)
    <time datetime="{{ $date->toDateString() }}">{{ $date->locale('th')->translatedFormat('j M') }} {{ $date->year + 543 }}</time>
@endif
