<div style="max-height:55vh;overflow-y:auto">
    @foreach ($items as $child)
        @if ($child->children->isEmpty())
            <a href="{{ url($child->url) }}" class="block px-4 py-2 text-sm hover:bg-gray-100 {{ request()->is(ltrim($child->url, '/')) ? 'text-tech-green-dark font-semibold' : 'text-gray-700' }}">
                {{ $child->name }}
            </a>
        @else
            <details>
                <summary class="px-4 py-2 text-sm cursor-pointer">{{ $child->name }}</summary>
                <div class="pl-4">
                    @if ($child->url !== '#')
                        <a class="block px-4 py-2 text-sm" href="{{ url($child->url) }}">{{ $child->name }}</a>
                    @endif
                    @foreach ($child->children as $leaf)
                        <a class="block px-4 py-2 text-sm hover:bg-gray-100" href="{{ url($leaf->url) }}">{{ $leaf->name }}</a>
                    @endforeach
                </div>
            </details>
        @endif
    @endforeach
</div>
