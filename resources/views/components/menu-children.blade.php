<div style="max-height:55vh;overflow-y:auto">
    @if ($rootMenu->url !== '#')
        <a class="block px-4 py-2 text-sm hover:bg-gray-100" href="{{ \App\Support\PublicLink::resolve($rootMenu->url) }}"><span @if($rootMenu->id === -1) data-draft @endif>{{ $rootMenu->name }}</span></a>
    @endif
    @foreach ($items as $child)
        @if ($child->children->isEmpty())
            <a href="{{ \App\Support\PublicLink::resolve($child->url) }}" class="block px-4 py-2 text-sm hover:bg-gray-100 {{ request()->is(ltrim($child->url, '/')) ? 'text-tech-green-dark font-semibold' : 'text-gray-700' }}">
                <span @if($child->id === -1) data-draft @endif>{{ $child->name }}</span>
            </a>
        @else
            <details>
                <summary class="px-4 py-2 text-sm cursor-pointer"><span @if($child->id === -1) data-draft @endif>{{ $child->name }}</span></summary>
                <div class="pl-4">
                    @if ($child->url !== '#')
                        <a class="block px-4 py-2 text-sm" href="{{ \App\Support\PublicLink::resolve($child->url) }}"><span @if($child->id === -1) data-draft @endif>{{ $child->name }}</span></a>
                    @endif
                    @foreach ($child->children as $leaf)
                        <a class="block px-4 py-2 text-sm hover:bg-gray-100" href="{{ \App\Support\PublicLink::resolve($leaf->url) }}"><span @if($leaf->id === -1) data-draft @endif>{{ $leaf->name }}</span></a>
                    @endforeach
                </div>
            </details>
        @endif
    @endforeach
</div>
