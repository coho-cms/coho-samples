<ul class="features">
    @foreach ($section->features as $feature)
        <li>
            <h2>{{ $feature->heading }}</h2>
            @if ($feature->text !== null)
                <p>{{ $feature->text }}</p>
            @endif
        </li>
    @endforeach
</ul>
