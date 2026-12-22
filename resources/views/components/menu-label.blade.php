@if ($item->id === -1)
    <span data-draft>{{ $item->name }}</span>
@else
    {{ $item->name }}
@endif
