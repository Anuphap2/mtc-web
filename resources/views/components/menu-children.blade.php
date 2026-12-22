<div style="max-height:55vh;overflow-y:auto">
    @if ($rootMenu->url !== '#')
        <a class="block px-4 py-2 text-sm hover:bg-gray-100" href="{{ url($rootMenu->url) }}">@include('components.menu-label', ['item' => $rootMenu])</a>
    @endif
    @foreach ($items as $child)
        @if ($child->children->isEmpty())
            <a href="{{ url($child->url) }}" class="block px-4 py-2 text-sm hover:bg-gray-100 {{ request()->is(ltrim($child->url, '/')) ? 'text-tech-green-dark font-semibold' : 'text-gray-700' }}">
                @include('components.menu-label', ['item' => $child])
            </a>
        @else
            <details>
                <summary class="px-4 py-2 text-sm cursor-pointer">@include('components.menu-label', ['item' => $child])</summary>
                <div class="pl-4">
                    @if ($child->url !== '#')
                        <a class="block px-4 py-2 text-sm" href="{{ url($child->url) }}">@include('components.menu-label', ['item' => $child])</a>
                    @endif
                    @foreach ($child->children as $leaf)
                        <a class="block px-4 py-2 text-sm hover:bg-gray-100" href="{{ url($leaf->url) }}">@include('components.menu-label', ['item' => $leaf])</a>
                    @endforeach
                </div>
            </details>
        @endif
    @endforeach
</div>
