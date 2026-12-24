<aside class="action">
    <h2>{{ $section->heading }}</h2>
    @if ($section->text !== null)
        <p>{{ $section->text }}</p>
    @endif
    @if ($section->linkUrl !== null)
        <a class="button" href="{{ $section->linkUrl }}">{{ $section->linkLabel ?? $section->heading }}</a>
    @endif
</aside>
