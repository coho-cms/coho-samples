{{-- A list of menu items, and the lists under them. --}}
<ul>
    @foreach ($items as $item)
        @php($here = $item['address'] === '/' ? request()->getPathInfo() === '/' : str_starts_with(request()->getPathInfo(), $item['address'] ?? '?'))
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
