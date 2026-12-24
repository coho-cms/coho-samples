{{-- A list of menu items, and the lists under them. Every address begins with the home page's, so
     that one is only here when it is the page. --}}
<ul>
    @foreach ($items as $item)
        @php($here = $item['address'] === $home ? request()->getPathInfo() === $home : str_starts_with(request()->getPathInfo(), $item['address'] ?? '?'))
        <li>
            @if ($item['address'] === null)
                <span>{{ $item['label'] }}</span>
            @else
                <a href="{{ $item['address'] }}"{!! $here ? ' aria-current="true"' : '' !!}>{{ $item['label'] }}</a>
            @endif
            @if ($item['items'] !== [])
                @include('parts.menu', ['items' => $item['items']])
            @endif
        </li>
    @endforeach
</ul>
